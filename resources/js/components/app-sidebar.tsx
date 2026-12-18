import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { BarChart3, ClipboardList, Gavel, Home, LayoutGrid, MapPin, MessageSquareWarning, Settings2, Users, Video } from 'lucide-react';
import AppLogo from './app-logo';

const mainNavItems: NavItem[] = [
    { title: 'Bosh sahifa', url: '/dashboard', icon: LayoutGrid },
    { title: 'Ishtirokchilar va reyting', url: '/participants', icon: Users },
    { title: 'Statistika', url: '/statistics', icon: BarChart3 },
    { title: 'Videolar va baholar', url: '/submissions', icon: Video },
    { title: 'Apellyatsiyalar', url: '/appeals', icon: MessageSquareWarning },
    { title: 'Bosqich va topshiriqlar', url: '/stages', icon: ClipboardList },
    { title: 'Hakamlar', url: '/judges', icon: Gavel },
    { title: 'Hududlar', url: '/regions', icon: MapPin },
    { title: 'Mahallalar', url: '/mahallas', icon: Home },
    { title: 'Platforma sozlamalari', url: '/platform-settings', icon: Settings2 },
];

export function AppSidebar() {
    const { pendingJudges } = usePage<SharedData>().props;
    const items = mainNavItems.map((item) => (item.url === '/judges' ? { ...item, badge: pendingJudges } : item));

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={items} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
