@extends('layouts.admin')
@section('title', 'Returns & Exchanges')
@section('heading', 'Returns & Exchange Requests')

@section('content')
<div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
      <tr>
        <th class="px-4 py-3">Request # / Order</th>
        <th class="px-4 py-3">Customer</th>
        <th class="px-4 py-3">Product &amp; Reason</th>
        <th class="px-4 py-3">Type</th>
        <th class="px-4 py-3">Status &amp; Note</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-ivory-100">
      @forelse($returns as $ret)
        <tr>
          <td class="px-4 py-3 font-mono font-bold">{{ $ret->request_number }}<br><span class="font-normal text-[10px] text-obsidian-700/60">{{ $ret->order_number }}</span></td>
          <td class="px-4 py-3">{{ $ret->customer_name }}<br><span class="text-[10px] text-obsidian-700/70">{{ $ret->customer_phone }}</span></td>
          <td class="px-4 py-3 max-w-xs"><p class="font-semibold">{{ $ret->product_name }}</p><p class="text-[11px] text-obsidian-700/70">{{ $ret->reason }}</p></td>
          <td class="px-4 py-3"><span class="rounded-full bg-gold-100 px-2.5 py-0.5 text-[10px] font-bold">{{ $ret->type }}</span></td>
          <td class="px-4 py-3">
            <form method="POST" action="{{ route('admin.returns.update', $ret) }}" class="flex flex-col gap-1.5 min-w-[180px]">
              @csrf @method('PATCH')
              <select name="status" class="rounded-lg border border-gold-300 bg-ivory-50 px-2 py-1 text-[11px] font-bold">
                @foreach(['REQUESTED','APPROVED','PICKUP_SCHEDULED','RECEIVED','COMPLETED','REJECTED'] as $st)
                  <option value="{{ $st }}" {{ $ret->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
              </select>
              <input type="text" name="admin_note" value="{{ $ret->admin_note }}" placeholder="Admin note..." class="rounded-lg border border-gold-200 px-2 py-1 text-[11px]" />
              <button class="rounded-full bg-obsidian-900 py-1 text-[10px] font-bold text-gold-200">Update</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="5" class="px-4 py-10 text-center text-obsidian-700/60">No return/exchange requests yet. Customers can submit them from /exchange.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
