# Security policy

Please do not report a security problem in a public issue, pull request, discussion or forum. A public report also informs people who want to misuse the problem, before website owners can update.

## Supported versions

| Version | Security fixes |
| --- | --- |
| The [latest release](https://github.com/slabbi/uddeIM/releases/latest) | Yes, in the next release |
| The development version (branch `main`) | Yes; do not use this version on a live website |
| Older releases | No, update to the latest release |
| Everything in the folder [`legacy`](legacy) | No, this is historical source |

This applies to the uddeIM component and to the modules, plugins and integrations in this repository. Report a problem in Joomla, Community Builder or Kunena itself to the makers of that software.

## Report a security problem

1. Open the [Security tab](https://github.com/slabbi/uddeIM/security) of this repository and look for the button **Report a vulnerability**. You need a GitHub account. Only you and the maintainers can read the report.
2. If the button is not there, private reporting is not switched on. In that case, open an [issue](https://github.com/slabbi/uddeIM/issues/new) that only says that you want to report a security problem in private. Do not say what the problem is or where it is. Wait with the details until a maintainer has given you a private way to send them.

Please include in the private report:

- the version of uddeIM, Joomla and PHP, and of Community Builder or Kunena if they are involved;
- the part of uddeIM and the settings that are involved;
- the steps to reproduce the problem, on a test website;
- what somebody can do with it, and which rights they need for that, such as guest, registered user or administrator;
- whether the problem is already public or is being misused, as far as you know;
- a proposed fix, if you have one.

Only test on a website that is yours or where you have permission. Do not send real messages, passwords or other personal data of users.

## What happens next

There is no fixed response time. The maintainers use the private report to ask questions, to discuss a fix and to agree with you on when the details become public.

Please keep the problem private until a release with the fix is available, or until the date that you agreed on. This gives website owners time to update. If the problem is already being misused, say so in the report, because it can then be better to warn website owners sooner.

Say in the report if you want to be named when the problem is made public.

If you get no response, you can report the problem to the [Vulnerable Extensions List](https://extensions.joomla.org/vulnerable-extensions/submit-a-report/) of Joomla. Its team asks you to try to contact the developer first.
