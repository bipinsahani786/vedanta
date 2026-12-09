@extends('layouts.app')
@section('content')

    <div class="pt-32 pb-12 px-6 lg:px-[5%] text-center border-b border-card-border bg-card-bg/30">
        <h4 class="text-accent-blue text-sm font-bold mb-3 uppercase tracking-wider">Legal</h4>
        <h1 class="text-4xl md:text-5xl font-extrabold text-text-main mb-6">Refund, Cancellation & Payment Policy</h1>
        <p class="text-text-main opacity-70 max-w-2xl mx-auto">Last updated: October 2023</p>
    </div>

    <div class="py-16 px-6 lg:px-[5%] max-w-4xl mx-auto">
        <div
            class="prose prose-sm md:prose-base prose-headings:text-text-main prose-p:text-text-main prose-p:opacity-80 prose-a:text-accent-blue max-w-none">
            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4"> Refund, Cancellation & Payment Policy</h2>
            <p class="mb-6 leading-relaxed">At Vedanta Placement Agency, we believe in maintaining complete transparency
                regarding
                our payment, cancellation, and refund practices. This policy explains how registration fees,
                placement service charges, cancellations, and refunds are handled.</p>
            <p>
                By making any payment through our website, you acknowledge that you have read,
                understood, and agreed to this policy.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">1. Registration Fees</h2>

            <p class="text-text-secondary leading-7 mb-4">
                Vedanta Placement Agency offers the following registration plans:
            </p>

            <div class="overflow-x-auto mb-6 rounded-xl border border-card-border">
                <table class="min-w-full border-collapse">
                    <thead>
                        <tr class="bg-card-bg border-b border-card-border">
                            <th class="border-r border-card-border px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-text-main">Registration Plan</th>
                            <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-text-main">Fee</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-card-border">
                        <tr>
                            <td class="border-r border-card-border px-4 py-3 text-text-main/90">Standard Registration</td>
                            <td class="px-4 py-3 font-semibold text-text-main">₹500</td>
                        </tr>
                        <tr>
                            <td class="border-r border-card-border px-4 py-3 text-text-main/90">Premium Registration</td>
                            <td class="px-4 py-3 font-semibold text-text-main">₹1,000</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="text-text-secondary leading-7 mb-4">
                The registration fee covers administrative and recruitment support services, including but not limited to:
            </p>

            <ul class="list-disc pl-6 mb-4 space-y-2">
                <li class="text-text-secondary leading-7">Candidate profile creation</li>
                <li class="text-text-secondary leading-7">Document verification</li>
                <li class="text-text-secondary leading-7">Resume screening</li>
                <li class="text-text-secondary leading-7">Profile management</li>
                <li class="text-text-secondary leading-7">Job matching</li>
                <li class="text-text-secondary leading-7">Interview coordination</li>
                <li class="text-text-secondary leading-7">Recruitment assistance</li>
                <li class="text-text-secondary leading-7">Candidate database maintenance</li>
            </ul>

            <p class="text-text-secondary leading-7 mb-4">
                Payment of the registration fee does not guarantee job placement, interview selection, or employment.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">2. Refund Policy</h2>

            <p class="text-text-secondary leading-7 mb-4">
                All registration fees paid to Vedanta Placement Agency are strictly non-refundable and non-transferable.
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                Once a registration has been successfully completed and the profile has been activated, no refund will be
                issued under any circumstances, including but not limited to:
            </p>

            <ul class="list-disc pl-6 mb-4 space-y-2">
                <li class="text-text-secondary leading-7">The candidate decides not to continue with the recruitment
                    process.</li>
                <li class="text-text-secondary leading-7">The candidate is not shortlisted by any employer.</li>
                <li class="text-text-secondary leading-7">The candidate is not selected after an interview.</li>
                <li class="text-text-secondary leading-7">The candidate declines a job offer.</li>
                <li class="text-text-secondary leading-7">The candidate accepts employment through another source.</li>
                <li class="text-text-secondary leading-7">The registration validity expires.</li>
                <li class="text-text-secondary leading-7">Incorrect or incomplete information is submitted by the candidate.
                </li>
                <li class="text-text-secondary leading-7">The candidate fails to attend scheduled interviews.</li>
                <li class="text-text-secondary leading-7">The candidate voluntarily withdraws from the recruitment process.
                </li>
            </ul>

            <p class="text-text-secondary leading-7 mb-4">
                Candidates are advised to review all details carefully before making any payment.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">3. Cancellation Policy</h2>

            <p class="text-text-secondary leading-7 mb-4">
                Candidates may request cancellation of their registration at any time by contacting our support team.
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                However:
            </p>

            <ul class="list-disc pl-6 mb-4 space-y-2">
                <li class="text-text-secondary leading-7">Cancellation of registration does not entitle the candidate to any
                    refund.</li>
                <li class="text-text-secondary leading-7">Cancellation does not waive any outstanding obligations arising
                    from successful placement through Vedanta Placement Agency.</li>
                <li class="text-text-secondary leading-7">Once cancelled, access to recruitment support and related services
                    may be discontinued.</li>
            </ul>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">4. Placement Service Charges</h2>

            <p class="text-text-secondary leading-7 mb-4">
                Vedanta Placement Agency does not collect placement service charges before successful joining.
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                Placement service charges become payable only after the candidate has successfully joined the hiring
                institution through our recruitment services.
            </p>

            <p class="text-text-secondary font-semibold mb-2">
                The applicable service charges are:
            </p>

            <p class="text-text-secondary font-semibold mb-2">
                Teaching Staff (PRT, TGT, PGT &amp; Classroom Teaching Roles)
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                Service Charge: 50% of the candidate's first month's gross salary.
            </p>

            <p class="text-text-secondary font-semibold mb-2">
                Example:
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                If the first month's gross salary is ₹40,000, the applicable service charge will be ₹20,000.
            </p>

            <p class="text-text-secondary font-semibold mb-2">
                Management / Leadership &amp; Non-Teaching Staff (Principal, Vice Principal, Academic Coordinator, Head of Boarding, Administrative &amp; Non-Teaching Roles)
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                Service Charge: 66.67% of the candidate's first month's gross salary, equivalent to 20 days' salary.
            </p>

            <p class="text-text-secondary font-semibold mb-2">
                Example:
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                If the first month's gross salary is ₹30,000, the applicable service charge will be ₹20,000.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">5. Payment Methods</h2>

            <p class="text-text-secondary leading-7 mb-4">
                Payments may be accepted through secure online payment methods made available on our website, including:
            </p>

            <ul class="list-disc pl-6 mb-4 space-y-2">
                <li class="text-text-secondary leading-7">UPI</li>
                <li class="text-text-secondary leading-7">Debit Cards</li>
                <li class="text-text-secondary leading-7">Credit Cards</li>
                <li class="text-text-secondary leading-7">Net Banking</li>
                <li class="text-text-secondary leading-7">Wallets</li>
                <li class="text-text-secondary leading-7">Other approved digital payment methods</li>
            </ul>

            <p class="text-text-secondary leading-7 mb-4">
                All online payments are processed through authorized and secure payment gateway partners.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">6. Failed or Duplicate Payments</h2>

            <p class="text-text-secondary leading-7 mb-4">
                If a payment fails but the amount is debited from your account, it is generally reversed automatically by
                your bank or payment service provider within the applicable settlement period.
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                In case of a duplicate payment, please contact our support team with the relevant payment details. Verified
                duplicate transactions may be reviewed and resolved in accordance with applicable banking and payment
                gateway procedures.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">7. Payment Confirmation</h2>

            <p class="text-text-secondary leading-7 mb-4">
                A payment will be considered successful only after confirmation is received from the payment gateway and
                reflected in our system.
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                Vedanta Placement Agency reserves the right to delay activation of services until payment verification is
                complete.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">8. Taxes</h2>

            <p class="text-text-secondary leading-7 mb-4">
                All applicable taxes, duties, or statutory charges, if any, shall be charged in accordance with the
                prevailing laws of India.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">9. Policy Updates</h2>

            <p class="text-text-secondary leading-7 mb-4">
                Vedanta Placement Agency reserves the right to amend or update this Refund, Cancellation &amp; Payment
                Policy at any time without prior notice.
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                The latest version published on our website shall supersede all previous versions.
            </p>

            <h2 class="text-2xl font-bold text-text-main mt-8 mb-4">10. Contact Us</h2>

            <p class="text-text-secondary leading-7 mb-4">
                For any payment, cancellation, or refund-related queries, please contact:
            </p>

            <p class="text-text-secondary leading-7 mb-2">
                Vedanta Placement Agency
            </p>

            <p class="text-text-secondary leading-7 mb-2">
                Email:
                <a href="mailto:vedantaplacementagency@gmail.com" class="text-primary hover:underline break-all">
                    vedantaplacementagency@gmail.com
                </a>
            </p>

            <p class="text-text-secondary leading-7 mb-2">
                Phone:
                <a href="tel:+917070938975" class="text-primary hover:underline">
                    +91 7070938975
                </a>
            </p>

            <p class="text-text-secondary leading-7 mb-4">
                Website:
                <a href="https://www.vedantaplacementagency.in" target="_blank" rel="noopener noreferrer"
                    class="text-primary hover:underline break-all">
                    www.vedantaplacementagency.in
                </a>
            </p>



        </div>


    </div>

@endsection