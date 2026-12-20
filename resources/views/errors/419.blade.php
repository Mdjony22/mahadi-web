@extends('errors.layout')

@section('title', '419 - সেশনের মেয়াদ শেষ')

@section('glow_color', 'rgba(14, 165, 233, 0.18)')
@section('badge_bg', 'rgba(14, 165, 233, 0.15)')
@section('badge_color', '#38bdf8')
@section('badge_border', 'rgba(14, 165, 233, 0.35)')
@section('badge_icon', 'fa-solid fa-clock-rotate-left')
@section('badge_text', '419 • SESSION EXPIRED')

@section('code_gradient', 'linear-gradient(135deg, #38bdf8 0%, #0284c7 50%, #0369a1 100%)')
@section('icon_bg', 'rgba(14, 165, 233, 0.12)')
@section('icon_color', '#38bdf8')
@section('icon_border', 'rgba(14, 165, 233, 0.3)')

@section('icon')
    <i class="fa-solid fa-hourglass-end"></i>
@endsection

@section('code', '419')
@section('title_bn', 'নিরাপত্তা সেশনের মেয়াদ শেষ হয়েছে')
@section('title_en', 'Page Expired / Security Token Timeout')

@section('description')
    দীর্ঘ সময় নিষ্ক্রিয় থাকার কারণে আপনার নিরাপত্তা সেশনের মেয়াদ শেষ হয়েছে। অনুগ্রহ করে পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।
@endsection
