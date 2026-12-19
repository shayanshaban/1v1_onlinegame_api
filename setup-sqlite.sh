#!/bin/bash
# PlayVerse SQLite Setup Script
# این اسکریپت به صورت خودکار SQLite را برای پروژه PlayVerse تنظیم می‌کند

echo "🧹 پاک‌سازی فایل‌های تمیز..."
rm -f database/database.sqlite

echo "📦 ایجاد دیتابیس SQLite جدید..."
touch database/database.sqlite

echo "🔓 تنظیم دسترسی‌های فایل..."
chmod 666 database/database.sqlite

echo "🚀 اجرای Migrationها..."
php artisan migrate --force

echo "✅ SQLite با موفقیت تنظیم شد!"

echo ""
echo "📝 برای انتقال از MySQL به SQLite:"
echo "1. از MySQL Desktop Tool یا phpMyAdmin، کل دیتابیس را Backup بگیرید"
echo "2. از Migrationهای Laravel استفاده کنید (php artisan make:migration ...)"
echo "3. سپس با فِل‌های Laravel نسخه SQLite دیتابیس را سیو کنید"