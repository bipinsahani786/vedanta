<x-mail::message>
<div style="text-align: center; margin-bottom: 25px;">
    <img src="{{ \App\Support\EmailDeliverability::logoUrl() }}" alt="Vedanta Placement Agency" style="height: 60px; max-width: 100%;">
</div>

# Profile Verified

Dear {{ $user->name }},

We are pleased to inform you that our team has successfully reviewed your submitted documents, and your profile is now officially verified.

You will now display the **Verified Badge** on your profile when schools review your application. This significantly increases your chances of being shortlisted for teaching positions.

<x-mail::button :url="route('candidate.dashboard')" color="success">
View Your Dashboard
</x-mail::button>

We encourage you to keep applying to jobs that match your profile. If you have any questions, feel free to reach out to us.

<x-mail::panel>
### Contact Us
**Vedanta Placement Agency**  
Career Point Building, 2nd floor,  
Patna, 800001, Bihar

**Website:** [vedantaplacementagency.in](https://vedantaplacementagency.in)  
**Email:** info@vedantaplacementagency.in  
**Phone:** +91-7070938975
</x-mail::panel>

Best regards,<br>
**The Vedanta Team**
</x-mail::message>
