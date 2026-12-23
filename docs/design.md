# HMS interface

A receptionist can open the dashboard, search for a patient, book a time, and check the waiting queue. The folded teal cross identifies HMS on the sign-in screen, navigation, favicon and print layout.

![Staff sign-in screen](sign-in.png)

## Design references

The [Heidi clinical workspace on Mobbin](https://mobbin.com/screens/6909f714-eeec-41a7-8769-977f6779a4f1?utm_source=chatgpt&utm_medium=ai-assistant&utm_source_platform=mcp) shows patient context next to clinical work. HMS keeps the patient name and identifier above the chart and provides direct access to history and booking.

The [Fresha activity dashboard on Mobbin](https://mobbin.com/screens/731a44d7-9481-4737-90fc-382dd7df163d?utm_source=chatgpt&utm_medium=ai-assistant&utm_source_platform=mcp) was a structural reference for a trend chart beside recent activity. HMS pairs appointment volume with queue tickets. The chart excludes cancelled bookings.

## Interface decisions

| Area       | Change                                                                                                    |
| ---------- | --------------------------------------------------------------------------------------------------------- |
| Spacing    | Shared page margins, compact navigation and aligned table rows                                            |
| Color      | White surfaces, dark text and teal actions. Status badges include text and a dot                          |
| Icons      | Lucide line icons with consistent stroke and sizing                                                       |
| Copy       | Page names, dates and action verbs replace greetings and decorative labels                                |
| Typography | Locally packaged DM Sans, Noto Sans Khmer and tabular numbers                                             |
| Layout     | Four daily counts, a time series, the queue, and direct booking and registration actions                  |
| Details    | Search with Ctrl or Command plus K, visible focus outlines and inline validation                          |
| Visuals    | Original vector hospital illustration and a data-backed appointment chart with keyboard-accessible points |
| Motion     | Short color changes and reduced-motion support                                                            |

The local Unslop skill by [Damir Sokolovsky](https://github.com/heydamir/unslop) guided the audit and review. The app serves its fonts, icons and artwork locally.
