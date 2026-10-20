import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue } from '../../types';
import { Centered, Minimal, Split } from './variants';

export type CustomerAuthProps = {
    eyebrow?: string;
    sideHeading?: string;
    image?: SfImageValue;
    loginHeading?: string;
    loginText?: string;
    registerHeading?: string;
    registerText?: string;
};

export default defineBlock<CustomerAuthProps>({
    type: 'customer_auth',
    label: 'Login and sign up',
    description: 'Where shoppers log in or create an account. Guests can still check out if you allow it.',
    category: 'support',
    locked: true,
    pageType: 'login',
    fields: {
        eyebrow: f.text('Small heading above (side panel)'),
        sideHeading: f.text('Side panel heading'),
        image: f.image('Side panel picture'),
        loginHeading: f.text('Log in heading'),
        loginText: f.text('Log in text'),
        registerHeading: f.text('Sign up heading'),
        registerText: f.text('Sign up text'),
    },
    defaultProps: {},
    variants: {
        split: { label: 'Picture and form', component: Split },
        centered: { label: 'Centred card', component: Centered },
        minimal: { label: 'Plain form', component: Minimal },
    },
});
