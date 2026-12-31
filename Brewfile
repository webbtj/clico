# Declarative macOS toolchain for Clico v2 (Homebrew 6.0+)
# Run: brew bundle --file=Brewfile

# Third-party taps with explicit remotes so trusted: true works cleanly on Homebrew 6.0+
tap "shivammathur/php", "https://github.com/shivammathur/homebrew-php", trusted: true
tap "shivammathur/extensions", "https://github.com/shivammathur/homebrew-extensions", trusted: true
tap "microsoft/tui-test", "https://github.com/microsoft/tui-test", trusted: true

# Core tooling & per-project PHP switching
brew "git"
brew "node"
brew "composer"
brew "direnv"
brew "tmux"

# Keg-only PHP matrix (do NOT run brew link --overwrite --force)
brew "shivammathur/php/php@8.3"
brew "shivammathur/php/php@8.4"
brew "shivammathur/php/php@8.5"

# Automated real-PTY E2E test runner
brew "microsoft/tui-test/tui-test"

# Extra macOS shells & multiplexers
brew "fish"
brew "bash"
brew "nushell"
brew "zellij"

# Native macOS terminals (wezterm@nightly locked; Terminal.app is built in)
cask "ghostty"
cask "iterm2"
cask "kitty"
cask "wezterm@nightly"

# Virtualization & Linux containers/GUI apps
cask "orbstack"

# Intentionally handled outside Brewfile
# Windows / ConPTY verification runs in GitHub Actions windows-latest CI
# (microsoft/tui-test bundles ConPTY).
