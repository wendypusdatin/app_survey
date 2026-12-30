<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FrontpageSetting extends Model
{
    protected $fillable = [
        'site_title',
        'site_subtitle',
        'logo_path',
        'favicon_path',
        'hero_badge',
        'hero_title',
        'hero_description',
        'primary_color',
        'secondary_color',
        'sticky_header',
        'show_login_button',
        'header_menus',
        'show_statistics_counter',
        'show_short_code_box',
        'items_per_category',
        'info_cards',
        'footer_about',
        'footer_text',
        'contact_email',
        'contact_phone',
        'contact_address',
        'service_hours',
        'footer_links',
    ];

    protected function casts(): array
    {
        return [
            'sticky_header' => 'boolean',
            'show_login_button' => 'boolean',
            'header_menus' => 'array',
            'show_statistics_counter' => 'boolean',
            'show_short_code_box' => 'boolean',
            'info_cards' => 'array',
            'footer_links' => 'array',
        ];
    }

    public static function current(): self
    {
        return self::first() ?? new self([
            'site_title' => 'APP Survey Enterprise',
            'primary_color' => '#0f766e',
            'secondary_color' => '#0369a1',
            'sticky_header' => true,
            'show_login_button' => true,
            'show_statistics_counter' => true,
            'show_short_code_box' => true,
            'items_per_category' => 6,
        ]);
    }
}
