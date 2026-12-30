<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create Account | MIRAKI JEWELS</title>
  <link rel="icon" type="image/png" href="/brand/meraqi-icon.png" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            obsidian: { 950: '#111214', 900: '#1C1D21', 800: '#272930', 700: '#3D3F47' },
            gold: { 50: '#FBF7EE', 100: '#F5E9DB', 200: '#EFE0BE', 300: '#E0CEA8', 400: '#CEB88A', 500: '#C0A97C', 600: '#A88C5D', 700: '#8A6F42', 800: '#6B5430' },
            ivory: { 50: '#FCFAF6', 100: '#F7F3EC', 200: '#EAE2D3', 300: '#DCD0B9' },
          },
          fontFamily: { serif: ['"Cormorant Garamond"', 'Georgia', 'serif'], sans: ['Inter', 'system-ui', 'sans-serif'] },
        }
      }
    }
  </script>
</head>
<body class="min-h-screen bg-obsidian-950 flex flex-col items-center justify-center px-4 py-10 font-sans">
  <div class="w-full max-w-md rounded-3xl border border-gold-500/35 bg-white p-8 shadow-2xl">
    <div class="text-center mb-6">
      <a href="{{ route('home') }}" class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border-2 border-gold-400 bg-obsidian-900 p-2 shadow-md">
        <img src="/brand/meraqi-monogram.png" alt="M" class="h-full w-full object-contain" />
      </a>
      <h1 class="mt-3 font-serif text-3xl text-obsidian-900">Create Account</h1>
      <p class="text-xs text-obsidian-700/70">Join MIRAKI JEWELS for fast checkout &amp; order tracking</p>
    </div>

    @if($errors->any())
      <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
      @csrf
      <div>
        <label class="mb-1 block text-xs font-semibold text-obsidian-800">Full Name *</label>
        <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-semibold text-obsidian-800">Email Address *</label>
        <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-semibold text-obsidian-800">Mobile Number *</label>
        <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="+91 ..." class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-semibold text-obsidian-800">Password (min 6 chars) *</label>
        <input type="password" name="password" required minlength="6" class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
      </div>
      <button class="w-full rounded-full bg-obsidian-900 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 transition hover:bg-gold-600 hover:text-white">Create Account</button>
    </form>

    <div class="mt-6 border-t border-ivory-200 pt-4 text-center space-y-2 text-xs text-obsidian-700/75">
      <p>Already have an account? <a href="{{ route('login') }}" class="font-bold text-gold-700 underline">Sign In</a></p>
      <p><a href="{{ route('home') }}" class="text-obsidian-700/60 hover:text-obsidian-900">← Back to Storefront</a></p>
    </div>
  </div>
</body>
</html>
