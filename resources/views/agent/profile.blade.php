@extends('layouts.agent')

@section('title', 'Agent Profile')
@section('page_title', 'এজেন্ট প্রোফাইল (Agent Profile)')
@section('page_description', 'এজেন্ট অ্যাকাউন্টের সম্পূর্ণ তথ্য, কমিশন হার ও নিরাপত্তা ব্যবস্থাপনা।')

@section('content')
<div class="space-y-4 sm:space-y-6">

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-sm"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-medium space-y-1">
            @foreach($errors->all() as $err)
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-xmark text-sm"></i>
                    <span>{{ $err }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Profile Overview Card -->
    <div class="p-5 sm:p-6 rounded-2xl sm:rounded-3xl bg-gradient-to-r from-slate-900 via-blue-950/40 to-slate-900 border border-slate-800 shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-2xl sm:text-3xl shadow-xl shadow-blue-500/20 shrink-0">
                {{ strtoupper(substr($agentModel->name ?? ($user->name ?? 'A'), 0, 1)) }}
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-lg sm:text-xl font-black text-white">{{ $agentModel->name ?? ($user->name ?? 'Agent') }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase tracking-wider flex items-center gap-1">
                        <i class="fa-solid fa-circle-check text-[9px]"></i>
                        <span>অনুমোদিত এজেন্ট</span>
                    </span>
                </div>
                <div class="text-xs text-slate-400 font-mono mt-1 flex flex-wrap items-center gap-3">
                    <span>@ {{ $agentModel->username ?? ($user->username ?? 'agent') }}</span>
                    <span>•</span>
                    <span class="text-amber-400 font-bold">Code: {{ $agentModel->code ?? ($agentProfile->agent_code ?? 'AGENT') }}</span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-4 w-full md:w-auto">
            <div class="flex-1 md:flex-initial p-4 bg-slate-950/80 rounded-2xl border border-slate-800 text-right">
                <div class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">মেইন ব্যালেন্স</div>
                <div class="text-xl font-black text-amber-300 font-mono">৳ {{ number_format($agentBalance, 2) }}</div>
            </div>
            <div class="flex-1 md:flex-initial p-4 bg-slate-950/80 rounded-2xl border border-slate-800 text-right">
                <div class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">কমিশন ব্যালেন্স</div>
                <div class="text-xl font-black text-emerald-400 font-mono">৳ {{ number_format($commissionBalance, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Agent Information Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left: Agent Details List -->
        <div class="lg:col-span-2 bg-[#151c2e] p-5 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-id-card text-blue-400"></i>
                    <span>এজেন্ট অ্যাকাউন্ট তথ্য</span>
                </h3>
                <span class="text-xs text-slate-400 font-mono">অফিশিয়াল রেকর্ড</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <!-- Name -->
                <div class="p-3.5 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">এজেন্টের পুরো নাম</div>
                    <div class="text-white font-bold text-sm">{{ $agentModel->name ?? ($user->name ?? 'N/A') }}</div>
                </div>

                <!-- Username -->
                <div class="p-3.5 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">ইউজারনেম</div>
                    <div class="text-white font-mono font-bold text-sm">@ {{ $agentModel->username ?? ($user->username ?? 'N/A') }}</div>
                </div>

                <!-- Agent Code -->
                <div class="p-3.5 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">এজেন্ট রেফারেল কোড</div>
                    <div class="text-amber-400 font-mono font-black text-sm">{{ $agentModel->code ?? ($agentProfile->agent_code ?? 'AGENT') }}</div>
                </div>

                <!-- Phone -->
                <div class="p-3.5 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">মোবাইল নম্বর</div>
                    <div class="text-white font-mono font-bold text-sm">{{ $agentModel->phone ?? ($user->phone ?? 'N/A') }}</div>
                </div>

                <!-- Top-Up Commission Rate -->
                <div class="p-3.5 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">প্লেয়ার টপ-আপ কমিশন হার</div>
                    <div class="text-emerald-400 font-mono font-bold text-sm">
                        {{ $agentModel->commission_rate ?? ($agentProfile->commission_rate ?? 5.0) }}%
                    </div>
                </div>

                <!-- Cashout Commission Rate -->
                <div class="p-3.5 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">উইথড্র / ক্যাশআউট কমিশন হার</div>
                    <div class="text-amber-400 font-mono font-bold text-sm">
                        {{ $agentModel->withdraw_commission_rate ?? (\App\Models\Setting::get('agent_withdraw_commission_rate', '2.00')) }}%
                    </div>
                </div>

                <!-- Email -->
                <div class="p-3.5 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">ইমেইল ঠিকানা</div>
                    <div class="text-white font-mono text-sm">{{ $agentModel->email ?? ($user->email ?? 'N/A') }}</div>
                </div>

                <!-- Joined Date -->
                <div class="p-3.5 bg-slate-900/80 rounded-xl border border-slate-800">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">যোগদানের তারিখ</div>
                    <div class="text-white font-mono text-sm">
                        {{ ($agentModel->created_at ?? $user->created_at ?? null) ? \Carbon\Carbon::parse($agentModel->created_at ?? $user->created_at)->timezone('Asia/Dhaka')->format('d M Y') : 'N/A' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Change Password Card -->
        <div class="bg-[#151c2e] p-5 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-800 shadow-xl space-y-4">
            <div class="pb-3 border-b border-slate-800">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-lock text-amber-400"></i>
                    <span>পাসওয়ার্ড পরিবর্তন</span>
                </h3>
                <p class="text-xs text-slate-400 mt-1">অ্যাকাউন্টের নিরাপত্তার জন্য নিয়মিত পাসওয়ার্ড আপডেট করুন।</p>
            </div>

            <form action="{{ route('agent.profile.update-password') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf

                <div>
                    <label class="block text-slate-300 font-bold mb-1">বর্তমান পাসওয়ার্ড</label>
                    <input type="password" name="current_password" required placeholder="বর্তমান পাসওয়ার্ড লিখুন" class="w-full bg-slate-900 border border-slate-700/80 rounded-xl p-2.5 text-white focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-slate-300 font-bold mb-1">নতুন পাসওয়ার্ড</label>
                    <input type="password" name="password" required minlength="6" placeholder="নতুন পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর)" class="w-full bg-slate-900 border border-slate-700/80 rounded-xl p-2.5 text-white focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-slate-300 font-bold mb-1">নতুন পাসওয়ার্ড নিশ্চিত করুন</label>
                    <input type="password" name="password_confirmation" required minlength="6" placeholder="নতুন পাসওয়ার্ড পুনরায় লিখুন" class="w-full bg-slate-900 border border-slate-700/80 rounded-xl p-2.5 text-white focus:outline-none focus:border-blue-500">
                </div>

                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer mt-2">
                    <i class="fa-solid fa-key"></i>
                    <span>পাসওয়ার্ড আপডেট করুন</span>
                </button>
            </form>
        </div>

    </div>

</div>
@endsection

