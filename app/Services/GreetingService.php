<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class GreetingService
{
    /**
     * Get personalized, role-aware, and time-based greeting.
     */
    public static function getGreeting(?User $user = null): string
    {
        if (!$user) {
            return __('Welcome to CargoTrace');
        }

        $now = Carbon::now();
        $hour = (int) $now->format('H');

        // Determine time segment
        if ($hour >= 5 && $hour < 12) {
            $timeGreeting = __('Good morning');
        } elseif ($hour >= 12 && $hour < 16) {
            $timeGreeting = __('Good afternoon');
        } elseif ($hour >= 16 && $hour < 19) {
            $timeGreeting = __('Good evening');
        } else {
            $timeGreeting = __('Good night');
        }

        $name = e($user->name);

        if ($user->isAdmin()) {
            return __('Welcome back, :name!', ['name' => $name]);
        } elseif ($user->isOperator()) {
            return __('Have a productive day, :name!', ['name' => $name]);
        } else {
            return __('Hello, :name! It\'s great to see you again.', ['name' => $name]);
        }
    }

    /**
     * Get time-based salutation prefix (e.g. "Selamat pagi", "Good morning").
     */
    public static function getTimeSalutation(): string
    {
        $hour = (int) Carbon::now()->format('H');

        if ($hour >= 5 && $hour < 12) {
            return __('Good morning');
        } elseif ($hour >= 12 && $hour < 16) {
            return __('Good afternoon');
        } elseif ($hour >= 16 && $hour < 19) {
            return __('Good evening');
        } else {
            return __('Good night');
        }
    }

    /**
     * Get role-tailored summary tagline.
     */
    public static function getRoleTagline(?User $user = null): string
    {
        if (!$user) {
            return __('Global shipment visibility, live vessel AIS tracking, and exception management platform.');
        }

        if ($user->isAdmin()) {
            return __('Monitor all shipping and operational activities across CargoTrace from a single dashboard.');
        } elseif ($user->isOperator()) {
            return __('Manage shipments, update journey checkpoints, and resolve operational exceptions.');
        } else {
            return __('Track your parcel journeys and receive live updates on delivery status.');
        }
    }
}
