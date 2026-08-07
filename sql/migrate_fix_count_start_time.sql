-- 修正进行中记录：start_time/count_date 与 created_at 不一致（曾用 CURTIME 时区错位）
UPDATE count_records
SET count_date = DATE(created_at),
    start_time = TIME(created_at)
WHERE finish_time IS NULL
  AND (count_date <> DATE(created_at) OR start_time <> TIME(created_at));
