# Contributing

Thanks for helping. Bug reports and pull requests are welcome.

How changes get from a branch to a release is described in the README's
[Contributing](README.md#contributing) section: running the checks in
Docker, branch names, commit messages, pull requests and releases. Please
read it before opening a pull request; that section is the one place the
rules are kept, so this file only points to it.

In short:

- Branch off `main`, and write each commit message as a
  [Conventional Commit](https://www.conventionalcommits.org). Pull requests
  are merged with a rebase, so every commit lands on `main` as written, and
  its type decides the next version and its changelog entry.
- Run `make check` before opening a pull request.
- A bug fix comes with a test that fails without it.
