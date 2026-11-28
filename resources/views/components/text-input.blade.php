@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-slate-300 focus:border-brand-700 focus:ring-brand-700/20 rounded-xl shadow-sm']) }}>
