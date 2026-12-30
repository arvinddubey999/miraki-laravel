@extends('layouts.admin')
@section('title', 'Customers')
@section('heading', 'Customer Directory')

@section('content')
<div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
      <tr>
        <th class="px-4 py-3">Customer</th>
        <th class="px-4 py-3">Email</th>
        <th class="px-4 py-3">Phone</th>
        <th class="px-4 py-3">Orders</th>
        <th class="px-4 py-3">Joined</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-ivory-100">
      @forelse($customers as $c)
        <tr>
          <td class="px-4 py-3 font-semibold text-obsidian-900">{{ $c->name }}</td>
          <td class="px-4 py-3">{{ $c->email }}</td>
          <td class="px-4 py-3">{{ $c->phone ?: '-' }}</td>
          <td class="px-4 py-3 font-bold">{{ $c->orders_count }}</td>
          <td class="px-4 py-3 text-obsidian-700/60">{{ $c->created_at->format('d M Y') }}</td>
        </tr>
      @empty
        <tr><td colspan="5" class="px-4 py-10 text-center text-obsidian-700/60">No registered customers yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
