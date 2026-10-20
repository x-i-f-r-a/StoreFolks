<x-mail::message>
# New sign-up

**{{ $user->name }}** just created an account.

<x-mail::table>
| | |
|:--|:--|
| Email | {{ $user->email }} |
| Signed up | {{ $user->created_at?->timezone('Asia/Kolkata')->format('j M Y, g:i a') }} IST |
| Total accounts | {{ $totalUsers }} |
</x-mail::table>

They have not set up a store yet; onboarding comes next.
</x-mail::message>
