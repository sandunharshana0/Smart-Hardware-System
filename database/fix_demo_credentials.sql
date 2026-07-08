-- Run this on an existing imported database if demo login still fails.
-- It resets the listed demo accounts to password: password123

UPDATE `users`
SET `password` = '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS',
    `is_approved` = 1,
    `status` = 'active'
WHERE `email` IN (
  'admin@hardwarestore.com',
  'owner@silvahardware.com',
  'mary@silvahardware.com',
  'kamal@gmail.com',
  'info@ceylontools.com'
);
