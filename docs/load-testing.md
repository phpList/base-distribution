# Load testing mail sending

Test how campaign sending behaves under load without a real mail provider. Mail goes to
[Mailpit](https://mailpit.axllent.org/) (a local catch-all SMTP sink with no message limit), optionally through
[Toxiproxy](https://github.com/Shopify/toxiproxy) to inject latency and connection resets.

**Only use this with disposable data.** Never point it at production subscribers or a real SMTP relay.

## 1. Start the stack

The `mailpit` and `toxiproxy` services are in `docker-compose.yml` under the `loadtest` profile. They don't start with a
normal `docker compose up`. `docker-compose.loadtest.yml` points the app's `MAILER_DSN` at Toxiproxy.

```bash
docker compose -f docker-compose.yml -f docker-compose.loadtest.yml --profile loadtest up -d
```

| What | Where |
|------|-------|
| Mailpit web UI and API | http://127.0.0.1:8025 |
| SMTP direct to Mailpit (no faults) | `127.0.0.1:1025` (`mailpit:1025` inside Docker) |
| SMTP through Toxiproxy | `127.0.0.1:2525` (`toxiproxy:2525` inside Docker) |
| Toxiproxy control API | http://127.0.0.1:8474 |

Choose the mailer with `MAILER_DSN`:

- `smtp://toxiproxy:2525` (default in the override): Mailpit behind Toxiproxy, so faults can be injected.
- `LOADTEST_MAILER_DSN=smtp://mailpit:1025`: baseline, no faults.
- `null://null`: messages are dropped in the mailer. This measures the application alone (message building, queries,
  Messenger overhead).

## 2. Create test data

Create a list, N confirmed subscribers (for example `loadtest-1@example.test` ...) and a campaign with status
`submitted` and an embargo in the past. Each recipient gets its own message, so 10,000 subscribers means 10,000 emails.

Start with 1,000 subscribers to check the setup, then raise it (10,000, 100,000).

`docker/loadtest/seed.sql` does this (MySQL 8, table prefix `phplist_`). Set the subscriber count with `@n`:

```bash
sed 's/@n := 10000/@n := 1000/' docker/loadtest/seed.sql \
  | docker compose exec -T db mysql -uphplist -pphplist phplistdb
```

It prints the `list_id` and `campaign_id`. Run it only against a disposable database. To remove the data afterwards,
delete the `loadtest-%@example.test` subscribers with their `phplist_listuser` and `phplist_usermessage` rows, then the
`loadtest` list and campaign, and clear Mailpit (`curl -X DELETE http://127.0.0.1:8025/api/v1/messages`).

## 3. Run a test

Run the commands inside the app container (`docker compose exec app php bin/console ...`).

```bash
# 1. Dispatch the submitted campaign(s) to the queue
php bin/console phplist:process-queue

# 2. Start one or more workers (repeat in separate terminals to compare 1, 4, 8 workers)
php bin/console messenger:consume async_email -vv --time-limit=3600 --memory-limit=256M
```

For a single foreground process instead of workers: `php bin/console phplist:send-campaigns -c <campaign id>`.

phpList's own throttling limits sending speed on purpose: the defaults (`MAILQUEUE_THROTTLE=5`, batch size 5 per 5 s, 600 s
max process time) allow only ~0.2 msg/s, so a 1,000-subscriber run sends ~118 mails per 10-minute run. The load-test override
sets throttle, batch size and batch period to `0` and the max process time to 3600 s. Set `LOADTEST_MAILQUEUE_THROTTLE`,
`LOADTEST_MAILQUEUE_BATCH_SIZE`, `LOADTEST_MAILQUEUE_BATCH_PERIOD` or `LOADTEST_MAX_PROCESS_TIME` to test with throttling on.
Check these settings before concluding that something is a bottleneck.

## 4. Inject faults

```bash
docker/loadtest/toxics.sh latency         # 50-200 ms per read/write (125 ms +/- 75)
docker/loadtest/toxics.sh latency 300 100 # custom latency and jitter
docker/loadtest/toxics.sh reset           # ~5% of connections reset
docker/loadtest/toxics.sh reset 0.2       # 20%
docker/loadtest/toxics.sh slow            # bandwidth cap
docker/loadtest/toxics.sh status          # show active toxics
docker/loadtest/toxics.sh off             # remove all toxics
```

With resets enabled, expect failed sends. The campaign handler sends each mail synchronously, inside the loop that
walks the recipients, so a failed send is not a Messenger retry and never reaches the `failed` queue (only the
`CampaignProcessorMessage` itself goes through the retry strategy). As in phpList3, the recipient is logged
(`Failed to send to: <id>`) and set back to `todo`, and a campaign with failed sends is not marked `sent`: it is
requeued (embargo one minute ahead, or `requeueInterval`) and the next `phplist:process-queue` run retries only the
recipients that are still `todo`. Delivery is therefore at-least-once: a reset after Mailpit accepted the mail still
counts as a failure, so that recipient gets the mail twice. Compare `usermessage` rows with Mailpit's total and unique
recipients to count the duplicates (with 30 % resets, 600 recipients: 7 failures, all delivered after one retry round,
3 of them duplicates).

Because the sends are synchronous, extra `messenger:consume` workers do not speed up a single campaign, and latency
adds up per mail (50-200 ms per SMTP read/write made 600 mails take about 330 s instead of 48 s).

## 5. What to measure

```bash
# Delivered so far (sample every few seconds to get messages/second)
curl -s 'http://127.0.0.1:8025/api/v1/messages?limit=1' | jq .total

# Queue depth (SQL)
SELECT queue_name, COUNT(*) FROM messenger_messages GROUP BY queue_name;

# Failed messages
php bin/console messenger:failed:show

# Worker memory
docker stats
```

Record per scenario: total time, messages per second, failed count, duplicates (compare `usermessage` rows with
Mailpit's total) and peak worker memory. A useful matrix is `null://null`, Mailpit direct, Mailpit + latency,
Mailpit + resets, each with 1, 4 and 8 workers.

## 6. Clean up

```bash
curl -X DELETE http://127.0.0.1:8025/api/v1/messages   # empty Mailpit
docker/loadtest/toxics.sh off
docker compose -f docker-compose.yml -f docker-compose.loadtest.yml --profile loadtest down
```

Delete the test subscribers, list and campaign from the database too.

## Bounce processing

Mailpit does not generate bounces. To test bounce handling at volume, feed generated bounce emails to the bounce
processor through an mbox file or a test IMAP/POP mailbox (for example GreenMail or Dovecot in Docker).
