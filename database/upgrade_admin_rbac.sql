CREATE TABLE IF NOT EXISTS `order_staff_assignments` (
    `order_id` int(11) NOT NULL,
    `staff_id` int(11) NOT NULL,
    `assigned_by` int(11) DEFAULT NULL,
    `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`order_id`, `staff_id`),
    KEY `idx_order_staff_assignments_staff_order` (`staff_id`, `order_id`),
    KEY `idx_order_staff_assignments_assigned_by` (`assigned_by`),
    CONSTRAINT `fk_order_staff_assignments_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_staff_assignments_staff`
        FOREIGN KEY (`staff_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_staff_assignments_assigner`
        FOREIGN KEY (`assigned_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
