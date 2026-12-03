import type { SVGAttributes } from 'react';

/** TypingLeague mark: a keycap with a "T". */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 40 40"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <path
                fillRule="evenodd"
                d="M8 3h24a6 6 0 0 1 6 6v18a6 6 0 0 1-6 6v1a3 3 0 0 1-3 3H11a3 3 0 0 1-3-3v-1a6 6 0 0 1-6-6V9a6 6 0 0 1 6-6Zm4 8v4h6v14h4V15h6v-4H12Z"
            />
        </svg>
    );
}
