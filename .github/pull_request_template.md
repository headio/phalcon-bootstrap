<!-- Thanks for contributing. The rules are in the README's "Contributing" section (see CONTRIBUTING.md). -->

## What and why

<!-- What does this change, and why? Link an issue if there is one. -->

## Checklist

- [ ] Each commit message is a Conventional Commit (`feat:`, `fix:`, `docs:`, ...). Pull requests are merged with a rebase, so every commit lands on `main` as written and its type decides the next version and changelog entry.
- [ ] A breaking change says so: `!` after the type, or a `BREAKING CHANGE:` footer.
- [ ] `make check` passes on PHP 8.2 (the oldest version supported) and on the default.
- [ ] A bug fix comes with a test that fails without it.
- [ ] The README (and CLAUDE.md) are updated if behavior or the workflow changed.
