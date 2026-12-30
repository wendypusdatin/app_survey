<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('frontpage_settings', function (Blueprint $table) {
            $table->string('favicon_path')->nullable()->after('logo_path');
            $table->boolean('sticky_header')->default(true)->after('secondary_color');
            $table->boolean('show_login_button')->default(true)->after('sticky_header');
            $table->jsonb('header_menus')->nullable()->after('show_login_button');
            $table->unsignedInteger('items_per_category')->default(6)->after('show_short_code_box');
            $table->text('footer_about')->nullable()->after('info_cards');
            $table->text('contact_address')->nullable()->after('contact_phone');
            $table->string('service_hours')->nullable()->after('contact_address');
            $table->jsonb('footer_links')->nullable()->after('service_hours');
        });

        DB::table('frontpage_settings')->update([
            'sticky_header' => true,
            'show_login_button' => true,
            'items_per_category' => 6,
            'header_menus' => json_encode([
                ['label' => 'Beranda', 'url' => '#top'],
                ['label' => 'Katalog Instrumen', 'url' => '#katalog'],
                ['label' => 'Informasi', 'url' => '#informasi'],
                ['label' => 'Kontak', 'url' => '#footer'],
            ]),
            'footer_about' => 'Portal resmi pengumpulan data survei, pemantauan evaluasi program, dan asesmen kelayakan berbasis standar nasional.',
            'service_hours' => 'Senin - Jumat, 08:00 - 16:00 WIB',
            'footer_links' => json_encode([
                ['label' => 'Portal Utama', 'url' => '/'],
                ['label' => 'Login Operator', 'url' => '/admin'],
            ]),
        ]);
    }

    public function down(): void
    {
        Schema::table('frontpage_settings', function (Blueprint $table) {
            $table->dropColumn([
                'favicon_path',
                'sticky_header',
                'show_login_button',
                'header_menus',
                'items_per_category',
                'footer_about',
                'contact_address',
                'service_hours',
                'footer_links',
            ]);
        });
    }
};
