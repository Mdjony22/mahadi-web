@extends('errors.layout')

@section('title', '404 - পৃষ্ঠা খুঁজে পাওয়া যায়নি')

@section('glow_color', 'rgba(255, 215, 0, 0.15)')
@section('badge_bg', 'rgba(255, 215, 0, 0.12)')
@section('badge_color', '#ffd700')
@section('badge_border', 'rgba(255, 215, 0, 0.3)')
@section('badge_icon', 'fa-solid fa-compass')
@section('badge_text', '404 • NOT FOUND')

@section('code_gradient', 'linear-gradient(135deg, #ffd700 0%, #ff8008 50%, #f59e0b 100%)')
@section('icon_bg', 'rgba(255, 215, 0, 0.1)')
@section('icon_color', '#fbbf24')
@section('icon_border', 'rgba(255, 215, 0, 0.25)')

@section('icon')
    <i class="fa-solid fa-ghost"></i>
@endsection

@section('code', '404')
@section('title_bn', 'পৃষ্ঠাটি খুঁজে পাওয়া যায়নি')
@section('title_en', 'Page or Game Not Found')

@section('description')
    আপনি যে পৃষ্ঠা, গেম বা লিঙ্কটি খুঁজছেন তা মুছে ফেলা হয়েছে, ইউআরএল পরিবর্তন হয়েছে বা সাময়িকভাবে অনুপলব্ধ রয়েছে। অনুগ্রহ করে মূল লবিতে ফিরে যান।
@endsection
