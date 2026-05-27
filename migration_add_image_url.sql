-- Migration: add image_url column to menu_items
ALTER TABLE menu_items ADD COLUMN image_url VARCHAR(255) DEFAULT NULL AFTER image_emoji;
