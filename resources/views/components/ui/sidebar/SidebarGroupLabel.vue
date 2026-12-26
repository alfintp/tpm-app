<script setup lang="ts">
import type { PrimitiveProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { Primitive } from "reka-ui"
import { cn } from "@/lib/utils"

const props = defineProps<PrimitiveProps & {
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <Primitive
    data-slot="sidebar-group-label"
    data-sidebar="group-label"
    :as="as"
    :as-child="asChild"
    :class="cn(
      'text-sidebar-foreground/80 ring-sidebar-ring flex h-8 shrink-0 items-center rounded-md px-3 text-xs font-semibold outline-hidden transition-[margin,opacity] duration-200 ease-linear focus-visible:ring-2 [&>svg]:size-4 [&>svg]:shrink-0',
      // Saat sidebar ditutup label dibuang dari tata letak. Versi lama hanya disembunyikan dengan opacity dan margin -32px, sehingga label tak terlihat menutupi item terakhir grup di atasnya (Stock, Approval) dan klik tidak sampai ke tombol.
      'group-data-[collapsible=icon]:hidden',
      props.class)"
  >
    <slot />
  </Primitive>
</template>
