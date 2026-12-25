<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import AppLayout from '@/layouts/AppLayout.vue';
import { index as senhasIndex } from '@/routes/senhas';

const page = usePage();

const mostrarLayoutAdmin = computed(() => {
    const autenticado = Boolean(page.props.auth?.user);
    const modoTotem = page.url.includes('totem=1');

    return autenticado && !modoTotem;
});
</script>

<template>
    <AppLayout
        v-if="mostrarLayoutAdmin"
        :breadcrumbs="[{ title: 'Emitir senha', href: senhasIndex() }]"
    >
        <slot />
    </AppLayout>
    <div v-else class="min-h-screen bg-background text-foreground">
        <slot />
        <Toaster />
    </div>
</template>
