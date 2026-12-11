import { Link, usePage } from '@inertiajs/react';
import { CalendarCheck, CalendarPlus, ClipboardList } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as doctorReservationsIndex } from '@/routes/doctor/reservations';
import { index as reservationsIndex } from '@/routes/reservations';
import { index as slotsIndex } from '@/routes/slots';
import type { NavItem, Role } from '@/types';

// 役割ごとのメニュー（表示の出し分けだけで、権限の判断はサーバー側で行う）
const navItemsByRole: Record<Role, NavItem[]> = {
    patient: [
        { title: '予約一覧', href: reservationsIndex(), icon: CalendarCheck },
        { title: '予約する', href: slotsIndex(), icon: CalendarPlus },
    ],
    doctor: [
        {
            title: '担当の予約',
            href: doctorReservationsIndex(),
            icon: ClipboardList,
        },
    ],
};

export function AppSidebar() {
    const { auth } = usePage().props;
    const mainNavItems = navItemsByRole[auth.user.role] ?? [];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
