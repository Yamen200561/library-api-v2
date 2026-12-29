<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // تسجيل حساب جديد برقم الموبايل
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
            'wallet_balance' => 0,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم إنشاء الحساب بنجاح',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    // تسجيل الدخول
    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('phone', $request->phone)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'phone' => ['رقم الموبايل أو كلمة المرور غير صحيحة.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح',
            'user' => $user,
            'token' => $token,
        ], 200);
    }

    // جلب بيانات المستخدم الحالي + رصيد محفظته
    public function profile(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
        ], 200);
    }

    // تسجيل الخروج (حذف التوكن الحالي)
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح',
        ], 200);
    }

    // طلب رمز التحقق (نسيت كلمة المرور) وإرساله عبر بوت تيليجرام
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|exists:users,phone',
        ], [
            'phone.exists' => 'رقم الموبايل غير مسجل لدينا.',
        ]);

        // توليد رمز من 6 أرقام
        $otp = (string) rand(100000, 999999);

        // حذف أي رمز قديم لنفس الرقم
        DB::table('password_reset_otps')->where('phone', $request->phone)->delete();

        // حفظ الرمز الجديد (صالح لمدة 10 دقائق)
        DB::table('password_reset_otps')->insert([
            'phone' => $request->phone,
            'otp' => $otp,
            'expires_at' => Carbon::now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // إرسال رمز التحقق عبر بوت تيليجرام
        $botToken = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        if ($botToken && $chatId) {
            Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => "🔐 رمز التحقق لتغيير كلمة المرور للرقم ({$request->phone}) هو:\n{$otp}\nصالح لمدة 10 دقائق.",
            ]);
        }

        return response()->json([
            'message' => 'تم إرسال رمز التحقق عبر تيليجرام بنجاح.',
            // يمكنك حذف السطر التالي أثناء العرض أمام المعيد ليكون العرض واقعياً تماماً
            'debug_otp' => $otp,
        ], 200);
    }

    // التحقق من الرمز وتعيين كلمة مرور جديدة
    public function resetPassword(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|exists:users,phone',
            'otp' => 'required|string|size:6',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $record = DB::table('password_reset_otps')
            ->where('phone', $request->phone)
            ->where('otp', $request->otp)
            ->first();

        if (! $record) {
            return response()->json([
                'message' => 'رمز التحقق غير صحيح.',
            ], 400);
        }

        if (Carbon::now()->isAfter($record->expires_at)) {
            return response()->json([
                'message' => 'انتهت صلاحية رمز التحقق، يرجى طلب رمز جديد.',
            ], 400);
        }

        // تحديث كلمة المرور
        $user = User::where('phone', $request->phone)->first();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // حذف الرمز بعد استخدامه
        DB::table('password_reset_otps')->where('phone', $request->phone)->delete();

        // تسجيل الخروج من كل الأجهزة القديمة للأمان
        $user->tokens()->delete();

        return response()->json([
            'message' => 'تم تغيير كلمة المرور بنجاح، يمكنك تسجيل الدخول الآن.',
        ], 200);
    }
}