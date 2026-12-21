<x-mail::message>
<div style="text-align: center; margin-bottom: 25px;">
    <img src="{{ \App\Support\EmailDeliverability::logoUrl() }}" alt="Vedanta Placement Agency" style="height: 60px; max-width: 100%;">
</div>

# Application Forwarded to School

Dear **{{ $application->candidate->name }}**,

Regarding your application for **{{ $application->jobPost->title }}**:

Your application and CV have been forwarded to the school for review. The school will assess your profile and let us know whether you have been shortlisted.

Weâ€™ll share the schoolâ€™s decision with you by email as soon as we receive it. Thank you for your patience and interest in this opportunity.

@if($application->remarks)
<x-mail::panel>
**Admin Remarks:**  
{{ $application->remarks }}
</x-mail::panel>
@endif

To check the status of your applications, you can log in to your candidate dashboard.

<x-mail::button :url="route('login')" color="success">
Go to Dashboard
</x-mail::button>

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
