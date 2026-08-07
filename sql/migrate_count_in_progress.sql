-- 允许点货进行中：finish_time 为空表示计时未结束
ALTER TABLE count_records MODIFY finish_time TIME NULL DEFAULT NULL;
