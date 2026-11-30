# Portfolio Release Checklist

## Demo
- [ ] Login page shows only approved demo credentials.
- [ ] Unrestricted administrator password is not public.
- [ ] Staff upload and processing verified.
- [ ] Manager review and decision verified.
- [ ] Unauthorized actions rejected server-side.
- [ ] Synthetic documents only.

## Security
- [ ] `APP_DEBUG=false` publicly.
- [ ] `.env` and secrets excluded from Git.
- [ ] Demo passwords are unique and strong.
- [ ] AI API keys protected.
- [ ] Uploaded files private and access-controlled.
- [ ] Upload validation verified.

## Deployment
- [ ] Hosted production database configured.
- [ ] Private storage configured.
- [ ] Queue worker supervised if required.
- [ ] Scheduler configured if used.
- [ ] Logging and error monitoring available.
- [ ] Backup and restore tested.
- [ ] HTTPS configured.
- [ ] Deployment smoke test completed.

## Portfolio
- [ ] README reviewed.
- [ ] Architecture diagram checked against implementation.
- [ ] Physical ERD generated from migrations.
- [ ] Workflow checked against actual behavior.
- [ ] Screenshots captured.
- [ ] Demo video recorded.
- [ ] Case study contains verified facts only.
- [ ] Temporary/permanent nature of demo URL stated accurately.
