@extends('errors.layout')

@section('title', '429 - অতিরিক্ত অনুরোধ')

@section('glow_color', 'rgba(234, 179, 8, 0.18)')
@section('badge_bg', 'rgba(234, 179, 8, 0.15)')
@section('badge_color', '#fde047')
@section('badge_border', 'rgba(234, 179, 8, 0.35)')
@section('badge_icon', 'fa-solid fa-gauge-high')
@section('badge_text', '429 • TOO MANY REQUESTS')

@section('code_gradient', 'linear-gradient(135deg, #fde047 0%, #eab308 50%, #ca8a04 100%)')
@section('icon_bg', 'rgba(234, 179, 8, 0.12)')
@section('icon_color', '#fde047')
@section('icon_border', 'rgba(234, 179, 8, 0.3)')

@section('icon')
    <i class="fa-solid fa-shield-virus"></i>
@endsection

@section('code', '429')
@section('title_bn', 'খুব দ্রুত অতিরিক্ত অনুরোধ এসেছে')
@section('title_en', 'Rate Limit Exceeded')

@section('description')
    নিরাপত্তা নিশ্চিত করতে অনুরোধের গতি সাময়িকভাবে সীমিত করা হয়েছে। অনুগ্রহ করে কয়েক সেকেন্ড অপেক্ষা করে আবার চেষ্টা করুন।
@endsection
