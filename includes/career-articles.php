<?php
return [
    'digital-marketing-portfolio-gurgaon' => [
        'title' => 'Digital marketing jobs in Gurgaon: a first portfolio project',
        'summary' => 'Build a one-page campaign for a fictional Gurgaon cafe and explain how you would measure lunch orders.',
        'keyword' => 'digital marketing',
        'body' => 'A hiring manager can learn a lot from one campaign if you show the decisions behind it. For this exercise, imagine a cafe near an office complex in Gurugram. The owner wants more weekday lunch pickups between noon and 2 pm.
## Write two versions of the same offer
For someone searching for lunch nearby, try "Order lunch for pickup near Sector 44. Choose your collection time." For a social post, show a packed lunch opening on a desk and ask "Only 20 minutes for lunch?" Both should lead to a menu with pickup times. Label all mockups as practice work.
## Show the numbers behind your recommendation
Imagine a search ad gets 80 clicks and eight orders. A social post drives 150 clicks and six orders. That gives order rates of 10% and 4%. Search produced more orders here, but you still need the cost of each campaign to compare cost per order.
## Present it in one minute
Put the brief, two mockups and a small results table on one page. End with a test you could run next week. For example, show the earliest pickup time beside each meal and measure whether more menu visitors finish checkout.'
    ],
    'hr-recruiter-phone-screen' => [
        'title' => 'HR recruiter interview questions: run a mock screening call',
        'summary' => 'Practice a five-minute call for a support vacancy and learn what to put in a recruiter handover note.',
        'keyword' => 'recruiter',
        'body' => 'An interviewer hands you a vacancy and asks you to call a candidate. Before starting, underline the must-have skills, office location, shift and salary range. Circle any details you need the hiring manager to confirm.
## How would you open the call?
Try "Hi Anu, this is Ravi calling about the support role you applied for. Is now a good time for five minutes? I would like to explain the shift and hear about a customer issue you handled." If the timing is poor, agree on another slot.
## What if the candidate has no formal experience?
Ask for an example from a college event, volunteer project or family business. Follow up with "What did the person need, what did you do and how did you know it worked?" Listen for a specific action. Use the same core questions for every candidate.
## What would you send the hiring manager?
A sample handover might read "Handled registration queries at two college events. Described checking duplicate entries and confirming the correction. Available for the advertised shift. Written support skills still need assessment." Explain which detail you would verify next and why.'
    ],
    'data-analyst-excel-project' => [
        'title' => 'Excel project for a junior data analyst resume',
        'summary' => 'Use a small order sheet to practice duplicate checks, returns and a pivot table you can explain in an interview.',
        'keyword' => 'data analyst',
        'body' => 'Start with a question a shop owner might ask. Which product had the highest delivered sales last week? Make a fictional sheet with order ID, product, units, unit price and delivery status. For this exercise each order contains one product.
## Build a sheet with a deliberate mistake
Enter A01 for two notebooks at Rs 50 each, A02 for three pens at Rs 20 each and A03 for one returned notebook at Rs 50. Mark A01 and A02 delivered. Copy A02 into a fourth row to simulate a repeated import.
## Check the rows before adding revenue
If IDs are in column A, enter =COUNTIF($A$2:$A$5,A2) in F2 and fill down. Inspect both rows marked 2. Keep the original sheet and remove the confirmed duplicate in a working copy. If a real order can contain several products, check line IDs before removing anything.
## Reconcile the result
Multiply units by price in a new column. Create a pivot table with product as rows, line total as the summed value and status filtered to delivered. You should see Rs 100 for notebooks and Rs 60 for pens. A total of Rs 220 suggests the extra pen order is still present.
## Explain it on your resume
Describe the question, the duplicate check and how you verified the total. Link to a read-only copy with a note identifying the data as fictional.'
    ],
    'qa-tester-bug-report' => [
        'title' => 'Software QA interview practice: write a useful bug report',
        'summary' => 'Follow a shopping cart example from the first failed check to a repeatable bug report and retest plan.',
        'keyword' => 'qa tester',
        'body' => 'Imagine testing a demo shop. You add two items, reduce the quantity to one and notice that the subtotal still includes both. An interview exercise may ask you to report this in a way another tester can reproduce.
## Give the report a searchable title
"Cart subtotal stays at Rs 800 after quantity drops from two to one" tells the team where to look. Record your test build, browser and device. State that the example has no discounts, shipping or taxes.
## Separate the steps from the result
Start with an empty cart. Add two units of a Rs 400 item. Open the cart, change the quantity to one and wait for the update indicator to finish.
Expected result: the cart shows one unit and a subtotal of Rs 400. Observed result: the quantity shows one but the subtotal remains Rs 800. Record whether refreshing changes the result. Attach a cropped image using test data.
## Plan the retest
Repeat the original steps on the fixed build. Then try increasing the quantity, removing the last item and updating one of two different products. Check that the cart and checkout agree. Avoid claiming a customer was charged incorrectly unless you verified the payment outcome in a test environment.'
    ],
    'frontend-developer-job-board' => [
        'title' => 'Frontend developer portfolio: build an accessible job filter',
        'summary' => 'Design a small job board that handles keyboard navigation, empty results and a shared search link.',
        'keyword' => 'frontend developer',
        'body' => 'A useful portfolio demo answers a simple question. Can a visitor find a role on a phone, share it and return to the same results? Build a page with twelve fictional openings across three cities and two work modes.
## Define the filtering rules first
Decide what happens when someone selects Gurgaon and Remote together. If the city represents a required office location, explain that choice beside the control. Include a clear filters button. Display the number of matches above the first result.
## Test a journey with no mouse
Start at the address bar and use Tab to reach each field. Check that the focus indicator is visible and every field has a label. Announce the updated count using a polite live region. When there are zero matches, keep the selected filters visible and offer a way to clear them.
## Make a shareable search
Store the selected values in the URL. Open the link in a new tab, refresh and use Back. Record what should happen each time. Try a long job title at a narrow width and check for horizontal scrolling.
## Show the finished work
Include a live demo, a short test checklist and one issue you fixed. A quick recording of the keyboard journey gives the reviewer a concrete starting point.'
    ],
    'sales-executive-mock-call' => [
        'title' => 'Sales executive interview: a mock call for freshers',
        'summary' => 'Practice opening a call, handling a price objection and agreeing on a useful follow-up.',
        'keyword' => 'sales executive',
        'body' => 'For a mock sales interview, imagine a small training centre has asked about scheduling software. The manager uses a spreadsheet and worries about cost. Your goal is to learn where the current process breaks down and agree on a next step.
## Open with a question the buyer can answer
"You mentioned that evening classes are hard to schedule. Could you walk me through the last change you had to make?" If the manager explains that two teachers booked the same room, ask how often that happens and who resolves it.
## Respond to "It costs too much"
Try "Is the concern the monthly fee or the time it would take to move your timetable?" Pause for the answer. If setup time is the problem, offer to demonstrate one week of sample classes. If the fee is the issue, ask which features are essential before discussing options.
## Close with a specific next step
"Could we spend 15 minutes on Thursday trying the room booking example together?" Confirm who should join. Send a short recap with the problem, proposed demonstration and time.
## Review your recording
Practice with a friend. Count how many questions you asked before describing the product. Mark any claim about savings or features you could not support, then repeat the call without it.'
    ],
    'content-writer-sample' => [
        'title' => 'Content writer jobs for freshers: create a writing sample',
        'summary' => 'Turn a vague course description into a useful landing page and show an editor how you made decisions.',
        'keyword' => 'content writer',
        'body' => 'A writing sample is easier to judge when the reader knows the assignment. Create a fictional weekend photography class for beginners. Your reader owns a phone, has two hours free on Saturday and wants better product photos.
## Give yourself a short brief
The class runs from 10 am to noon. Students bring a phone and one small product. The instructor supplies backgrounds. The desired action is to reserve a seat. Leave the price out until the organiser confirms it.
## Rewrite an empty promise
First draft: "Unlock your creative potential with our exciting workshop."
Edited version: "Photograph your first product with a phone this Saturday. Bring a small item and spend two hours practicing window lighting, framing and simple edits. We provide the backgrounds."
The second version answers three questions. What will I make? What should I bring? How much time do I need?
## Hand in an editor-ready sample
Add a headline, a short paragraph, a booking button label and two practical questions. Include a separate note asking the organiser to confirm the price and venue before publication. Mark the assignment as a sample. Showing an unresolved fact gives an editor a reason to trust your process.'
    ],
    'graphic-designer-case-study' => [
        'title' => 'Graphic designer portfolio: show one campaign across three sizes',
        'summary' => 'Build a poster, square post and mobile story from one brief while keeping the message easy to read.',
        'keyword' => 'graphic designer',
        'body' => 'Design a fictional college book exchange. Visitors need to know what to bring, when to arrive and where to go. Use the same event details on an A4 poster, a square social post and a vertical story.
## Start in black and white
Write "Bring a book. Take a book." as the headline. Add the date, time, library entrance and one rule about book condition. Sketch two layouts. In one, the headline dominates. In the other, the date is the first thing a viewer sees.
## Change the layout for each use
On the poster, make the location readable from a few steps away. On the square post, group the date and place so they survive a small preview. On the story, keep essential text away from the top and bottom controls. View the export on a real phone.
## Run a five-second test
Show a design to a friend for five seconds. Hide it and ask what the event is, where it happens and what they need to bring. If they remember the artwork but miss the venue, adjust the hierarchy and try again.
## Present the decision
Place the first sketch beside the revision. Caption the specific change and the feedback behind it. Identify the work as a self-directed project.'
    ],
    'video-editor-showreel' => [
        'title' => 'Junior video editor showreel: plan a 45-second cut',
        'summary' => 'Organise your own footage into a short reel that shows pacing, captions and a clear editing decision.',
        'keyword' => 'video editor',
        'body' => 'A reviewer may watch your reel on a phone with the sound off. Start with a sequence that still makes sense in silence. Use footage you recorded or have permission to show and keep a list of your contributions.
## Seconds 0 to 10: show an action
Try a coffee preparation sequence. Cut from beans hitting the grinder to a close shot of the switch and then to the first pour. Keep the direction of movement consistent. Watch once at normal speed and check whether any cut feels confusing.
## Seconds 10 to 30: show two editing skills
Use a short spoken clip with readable captions. Break lines at natural pauses and check the spelling of names. Follow it with a product sequence that changes pace. Let the viewer see the finished product before the next cut.
## Seconds 30 to 45: show what changed
Use a brief before-and-after comparison of a colour correction or a tightened interview answer. Label your contribution, especially if someone else shot the footage. Finish with your name and a professional contact method.
## Test the delivery link
Open it in a signed-out browser on a phone. Check playback, caption size and audio changes between clips. Keep a separate link to a longer edit for reviewers who want to see how you handle a full story.'
    ],
    'it-project-coordinator-tracker' => [
        'title' => 'IT project coordinator internship: build a weekly status report',
        'summary' => 'Practice tracking owners, dependencies and delivery risks with a sample website launch.',
        'keyword' => 'project coordinator',
        'body' => 'Imagine a team preparing a registration page for a Friday launch. The designer has finished the mobile layout. Development is waiting for the final form fields. Testing needs a working build by Thursday morning.
## Make a tracker that explains delays
Create columns for task, owner, due date, status, dependency and next action. For the form, write "Waiting for the event lead to confirm whether phone number is required by Wednesday noon." Give the follow-up to one named person.
## Write a short update for the team
"Mobile layout is ready. The developer needs the final field list today to deliver the build by Thursday morning. If approval slips, the test window falls below one day. Please confirm the required fields by noon or nominate someone who can."
This gives the reader a decision and a deadline. Keep the detailed task history in the tracker.
## Prepare for an interview follow-up
What would you do if the decision arrived late? Ask the developer for a revised estimate, confirm the minimum checks with the tester and send the lead two options with their consequences. Record who approved the revised plan.
## Share the sample
Include a one-page tracker and the update in your portfolio. Use fictional names and dates. Be ready to explain which task controls the launch date and why.'
    ],
];
