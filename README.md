# 🏨 Laravel Hotel Booking Task

A complete Laravel hotel booking system built for the **Laravel Intern Candidate Task**.  
Implements room availability, weekend pricing, multi-night discounts, and smart date handling — all clean, simple, and production-style.

---

## 🧠 Overview

This project is a hotel room booking system developed in **Laravel**, following the given specification exactly.

**Core Features**
- 3 Room Categories
- 3 Rooms per Category per Day (capacity)
- Weekend surcharge: **+20%** (Friday & Saturday)
- Discount: **10%** for 3 or more consecutive nights
- Disabled calendar dates for full-booked or past days
- Inclusive date range (both from/to included)
- "Thank You" page showing booking summary & pricing breakdown

---

## ✨ Features

- 3 room categories (Premium Deluxe, Super Deluxe, Standard Deluxe)  
- Weekend surcharge (+20%) for Friday & Saturday  
- 10% discount for stays ≥ 3 nights  
- 3 rooms per category per day (availability check)  
- Disabled full-booked & past dates in calendar  
- Inline form validation (frontend + backend)  
- Dynamic pricing & instant feedback using AJAX  
- Clean service layer for pricing logic  
- Thank You page with detailed price breakdown  

---

## 🧩 Tech Stack

| Component | Technology |
|------------|-------------|
| **Backend** | Laravel 12, PHP 8.2 |
| **Frontend** | Blade, Bootstrap 5, jQuery, Flatpickr |
| **Database** | MySQL |
| **Tools / Libraries** | Eloquent ORM, Carbon, AJAX, JSON API |

---

## ⚙️ Installation Guide

```bash
# Clone repository
git clone https://github.com/AlMamunFarhad/hotel-booking-task-farhad.git
cd hotel-booking-task-farhad

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate app key
php artisan key:generate

# Configure your database in .env
DB_DATABASE=hotel_booking_task_farhad
DB_USERNAME=root
DB_PASSWORD=

# Run migrations
php artisan migrate

# Seed room categories
php artisan db:seed

# Start development server
php artisan serve

