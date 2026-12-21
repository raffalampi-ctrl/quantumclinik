import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavItem } from '@/types';

export function NavMain({ items }: { items: NavItem[] }) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <SidebarGroup className="px-2 py-1">
            <SidebarGroupLabel className="text-[11px] font-semibold tracking-wider text-muted-foreground/80 uppercase">
                QuantumClinik
            </SidebarGroupLabel>
            <SidebarMenu className="gap-1">
                {items.map((item) => {
                    const active = isCurrentUrl(item.href);
                    return (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton
                                asChild
                                isActive={active}
                                tooltip={{ children: item.title }}
                                className="quantum-nav-link h-10 rounded-xl px-2 transition-all duration-200 hover:bg-sidebar-accent/70 data-[active=true]:bg-sidebar-accent/85 data-[active=true]:shadow-[inset_0_1px_0_rgba(255,255,255,0.2)]"
                            >
                                <Link
                                    href={item.href}
                                    prefetch
                                    data-active={active ? 'true' : 'false'}
                                >
                                    {item.icon && (
                                        <span className="quantum-nav-icon text-teal-600 dark:text-teal-300">
                                            <item.icon className="size-4" />
                                        </span>
                                    )}
                                    <span className="flex-1 truncate font-medium">
                                        {item.title}
                                    </span>
                                    {item.badge !== undefined && (
                                        <span className="ml-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-teal-600 px-1.5 text-[10px] font-bold text-white shadow-xs">
                                            {item.badge}
                                        </span>
                                    )}
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
