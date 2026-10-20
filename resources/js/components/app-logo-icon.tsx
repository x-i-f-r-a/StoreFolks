import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path
                d="M13 13.5V11a7 7 0 0 1 14 0v2.5"
                fill="none"
                stroke="currentColor"
                strokeWidth="3"
                strokeLinecap="round"
            />
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M7.4 12.5h25.2a1.5 1.5 0 0 1 1.5 1.62l-1.7 20A3 3 0 0 1 29.4 37H10.6a3 3 0 0 1-3-2.88l-1.7-20A1.5 1.5 0 0 1 7.4 12.5ZM15 18.2v13.8h3.4v-5h6.2v-3.1h-6.2v-2.6h7.6v-3.1H15Z"
            />
        </svg>
    );
}
