ALTER TABLE count_records
  ADD COLUMN time_segments JSON DEFAULT NULL AFTER finish_time;
