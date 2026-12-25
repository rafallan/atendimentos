<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Headphones,
    LayoutGrid,
    MonitorSpeaker,
    Settings2,
    Ticket,
    Tv,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, documentacao, painelPublico } from '@/routes';
import { index as gruposAtendimento } from '@/routes/grupos-atendimento';
import { index as painelAtendimento } from '@/routes/painel-atendimento';
import { index as senhas } from '@/routes/senhas';
import type { NavItem } from '@/types';

const page = usePage();
const isAdmin = computed(
    () => (page.props.auth?.user as { tipo?: string } | null)?.tipo === 'admin',
);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        {
            title: 'Atendimento',
            href: painelAtendimento(),
            icon: Headphones,
        },
        {
            title: 'Emitir senha',
            href: senhas(),
            icon: Ticket,
        },
        {
            title: 'Painel público (TV)',
            href: painelPublico(),
            icon: Tv,
        },
    ];

    if (isAdmin.value) {
        items.push({
            title: 'Cadastros',
            href: gruposAtendimento(),
            icon: Settings2,
        });
    }

    return items;
});

const documentationNavItems: NavItem[] = [
    {
        title: 'Documentação',
        href: documentacao(),
        icon: BookOpen,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Painel TV',
        href: painelPublico(),
        icon: MonitorSpeaker,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
            <NavMain label="Ajuda" :items="documentationNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
