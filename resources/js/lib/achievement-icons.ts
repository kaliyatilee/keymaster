import type { LucideIcon } from 'lucide-react';
import {
    Award,
    Crown,
    Flame,
    Gauge,
    GraduationCap,
    Sparkles,
    Swords,
    Target,
    Trophy,
    Zap,
} from 'lucide-react';

const icons: Record<string, LucideIcon> = {
    award: Award,
    crown: Crown,
    flame: Flame,
    gauge: Gauge,
    'graduation-cap': GraduationCap,
    sparkles: Sparkles,
    swords: Swords,
    target: Target,
    trophy: Trophy,
    zap: Zap,
};

export function achievementIcon(name: string): LucideIcon {
    return icons[name] ?? Award;
}
