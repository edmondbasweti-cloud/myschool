-- Correct the seeded afternoon periods, which were previously stored as morning times.
-- Only update the untouched default rows so manually configured periods remain unchanged.
UPDATE timetable_periods
SET end_time='13:15:00'
WHERE period_number=6 AND start_time='12:30:00' AND end_time='01:15:00' AND break_type='Lunch Break';

UPDATE timetable_periods
SET start_time='13:15:00',end_time='14:15:00'
WHERE period_number=7 AND start_time='01:15:00' AND end_time='02:15:00' AND break_type IS NULL;

UPDATE timetable_periods
SET start_time='14:15:00',end_time='15:15:00'
WHERE period_number=8 AND start_time='02:15:00' AND end_time='03:15:00' AND break_type IS NULL;
