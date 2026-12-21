@extends('errors.layout')

@section('title', 'System Maintenance - ' . (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')))

@section('glow_color', 'rgba(168, 85, 247, 0.18)')
@section('badge_bg', 'rgba(168, 85, 247, 0.15)')
@section('badge_color', '#c084fc')
@section('badge_border', 'rgba(168, 85, 247, 0.35)')
@section('badge_icon', 'fa-solid fa-wrench')
@section('badge_text', 'SYSTEM MAINTENANCE')

@section('code_gradient', 'linear-gradient(135deg, #c084fc 0%, #9333ea 50%, #7e22ce 100%)')
@section('icon_bg', 'rgba(168, 85, 247, 0.12)')
@section('icon_color', '#c084fc')
@section('icon_border', 'rgba(168, 85, 247, 0.3)')

@section('icon')
    <i class="fa-solid fa-gear fa-spin"></i>
@endsection

@section('code', '503')
@section('title_bn', \App\Models\Setting::get('maintenance_notice_title') ?: 'সিস্টেম মেইনটেন্যান্স চলছে')
@section('title_en', "We'll be back soon!")

@section('description')
    {!! nl2br(e(\App\Models\Setting::get('maintenance_notice') ?: 'উন্নত পারফরম্যান্স ও সর্বাধুনিক সিকিউরিটি আপগ্রেডের জন্য আমাদের প্ল্যাটফর্ম সাময়িক মেইনটেন্যান্সে রয়েছে। খুব শীঘ্রই সম্পূর্ণ সেবা পুনরায় চালু করা হবে।')) !!}
@endsection
