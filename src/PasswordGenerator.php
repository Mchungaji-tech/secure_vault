<?php

namespace App;

class PasswordGenerator
{
    public static function generate(int $length = 16, ?string $type = null): string
    {
        $length = max(8, $length);
        $type = $type ?: 'mixed';

        $chars = [];
        if ($type === 'alphanumeric') {
            $chars = array_merge(range('a', 'z'), range('A', 'Z'), range('0', '9'));
        } elseif ($type === 'numeric') {
            $chars = array_merge(range('0', '9'));
        } elseif ($type === 'lowercase') {
            $chars = array_merge(range('a', 'z'));
        } elseif ($type === 'uppercase') {
            $chars = array_merge(range('A', 'Z'));
        } else {
            $symbols = '!@#$%^&*()-_=+[]{}|;:,.<>?';
            $chars = array_merge(range('a', 'z'), range('A', 'Z'), range('0', '9'), str_split($symbols));
        }

        $max = count($chars) - 1;
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, $max)];
        }

        return $password;
    }

    public static function strength(string $password): array
    {
        $score = 0;
        $length = strlen($password);

        if ($length >= 8) {
            $score++;
        }
        if ($length >= 12) {
            $score++;
        }
        if ($length >= 16) {
            $score++;
        }
        if (preg_match('/[a-z]/', $password)) {
            $score++;
        }
        if (preg_match('/[A-Z]/', $password)) {
            $score++;
        }
        if (preg_match('/[0-9]/', $password)) {
            $score++;
        }
        if (preg_match('/[^A-Za-z0-9]/', $password)) {
            $score++;
        }

        $levels = [
            1 => ['label' => 'Weak', 'color' => 'rose-400', 'bg' => 'bg-rose-500/10', 'border' => 'border-rose-400/30'],
            2 => ['label' => 'Fair', 'color' => 'orange-400', 'bg' => 'bg-orange-500/10', 'border' => 'border-orange-400/30'],
            3 => ['label' => 'Good', 'color' => 'amber-400', 'bg' => 'bg-amber-500/10', 'border' => 'border-amber-400/30'],
            4 => ['label' => 'Strong', 'color' => 'lime-400', 'bg' => 'bg-lime-500/10', 'border' => 'border-lime-400/30'],
            5 => ['label' => 'Strong', 'color' => 'lime-400', 'bg' => 'bg-lime-500/10', 'border' => 'border-lime-400/30'],
            6 => ['label' => 'Excellent', 'color' => 'emerald-400', 'bg' => 'bg-emerald-500/10', 'border' => 'border-emerald-400/30'],
            7 => ['label' => 'Excellent', 'color' => 'emerald-400', 'bg' => 'bg-emerald-500/10', 'border' => 'border-emerald-400/30'],
        ];

        $level = $levels[min($score, 7)] ?: ['label' => 'Weak', 'color' => 'rose-400', 'bg' => 'bg-rose-500/10', 'border' => 'border-rose-400/30'];

        return [
            'score' => $score,
            'label' => $level['label'],
            'color' => $level['color'],
            'bg' => $level['bg'],
            'border' => $level['border'],
            'percentage' => min(100, round(($score / 7) * 100)),
        ];
    }
}

