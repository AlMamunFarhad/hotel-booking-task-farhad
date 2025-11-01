<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookingTask\BookingController;



Route::get('/', [BookingController::class,'form'])->name('booking.form');
Route::post('/availability', [BookingController::class,'availability'])->name('booking.availability'); 
Route::post('/book', [BookingController::class,'store'])->name('booking.store');
Route::get('/thank-you/{id}', [BookingController::class,'thankYou'])->name('booking.thankyou');
Route::get('/disabled-dates', [BookingController::class,'disabledDates'])->name('booking.disabledDates'); 
