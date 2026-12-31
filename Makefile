# ==============================================================================
# Clico Declarative Provisioning & Isolated Manual Terminal/Shell Lab Launcher
# ==============================================================================
# Outer project dir: ~/Projects/personal/clico/ (holds pre-track-a.md & terminal-lab.md)
# Cloned Git repo:   ~/Projects/personal/clico/clico/ ($(CURDIR))
# Tier 1 (.local-lab/): shell rc/history/sockets, Composer & npm caches, repo-local freebuff
# Tier 2 (~/clico-lab/): OrbStack backups/exports
# Windows/ConPTY: GitHub Actions windows-latest CI (tui-test trace & SVG screenshot artifacts)

SHELL := /bin/bash
.DEFAULT_GOAL := help

PLAYGROUND_DIR ?= $(CURDIR)/playground
PHP83_BIN      ?= /opt/homebrew/opt/php@8.3/bin
PHP_BIN        ?= $(if $(wildcard $(PHP83_BIN)/php),$(PHP83_BIN)/php,php)

LAB_LOCAL      ?= $(CURDIR)/.local-lab
LAB_HOME       := $(LAB_LOCAL)/home
LAB_CONFIG     := $(LAB_HOME)/.config
LAB_DATA       := $(LAB_HOME)/.local/share
LAB_STATE      := $(LAB_HOME)/.local/state
LAB_CACHE      := $(LAB_LOCAL)/cache
LAB_NPM        := $(LAB_LOCAL)/npm
LAB_TMP        := $(LAB_LOCAL)/tmp
LAB_TMUX_DIR   := $(LAB_LOCAL)/tmux
LAB_HOST_DIR   ?= $(HOME)/clico-lab

LAB_PATH       := $(LAB_NPM)/bin:$(PHP83_BIN):$(PATH)

LAB_ENV = env \
	PATH="$(LAB_PATH)" \
	XDG_CONFIG_HOME="$(LAB_CONFIG)" \
	XDG_DATA_HOME="$(LAB_DATA)" \
	XDG_STATE_HOME="$(LAB_STATE)" \
	XDG_CACHE_HOME="$(LAB_CACHE)" \
	COMPOSER_HOME="$(LAB_LOCAL)/composer" \
	COMPOSER_CACHE_DIR="$(LAB_CACHE)/composer" \
	NPM_CONFIG_CACHE="$(LAB_CACHE)/npm" \
	TMPDIR="$(LAB_TMP)"

ORB_UBUNTU     ?= clico-ubuntu
ORB_FEDORA     ?= clico-fedora
ORB_MACHINE    ?=

SCRIPT         ?= _smoke.php
CMD            ?= php -v
CONFIRM         ?= 0
DELETE_HOST_LAB ?= 0

.PHONY: help list run \
	setup-lab-dirs setup-brew setup-pwsh setup-orb lab-teardown \
	shell-zsh shell-bash3 shell-bash5 shell-sh shell-fish shell-nu shell-pwsh shell-tmux shell-zellij \
	term-terminal term-ghostty term-iterm term-kitty term-wezterm term-alacritty \
	orb-ubuntu orb-fedora \
	orb-gui-ptyxis orb-gui-konsole orb-gui-foot orb-gui-gnome-terminal orb-gui-xterm \
	docker-alpine docker-alpine-dumb

help: ## Show all targets, variable overrides, and examples
	@echo "Clico Isolated Lab & Playground Launcher"
	@echo "  playground: $(PLAYGROUND_DIR)"
	@echo "  state dir:  $(LAB_LOCAL) (untracked)"
	@echo "  host dir:   $(LAB_HOST_DIR) (outside repo & mounts)"
	@awk '/^##@ / { printf "\n=== %s ===\n", substr($$0, 5); next } \
		/^[a-zA-Z0-9_-]+:.*## / { \
			target = $$1; sub(/:.*/, "", target); \
			pos = index($$0, "## "); desc = substr($$0, pos + 3); \
			printf "  %-24s %s\n", target, desc; \
		}' "$(firstword $(MAKEFILE_LIST))"

##@ Declarative Setup & Teardown

setup-lab-dirs: ## Create .local-lab/ & ~/clico-lab/ and seed isolated rc files
	@mkdir -p \
		"$(LAB_HOME)/zsh" \
		"$(LAB_HOME)/bash" \
		"$(LAB_HOME)/sh" \
		"$(LAB_CONFIG)/fish" \
		"$(LAB_CONFIG)/nushell" \
		"$(LAB_CONFIG)/tmux" \
		"$(LAB_CONFIG)/zellij" \
		"$(LAB_DATA)" \
		"$(LAB_STATE)" \
		"$(LAB_CACHE)/composer" \
		"$(LAB_CACHE)/npm" \
		"$(LAB_LOCAL)/composer" \
		"$(LAB_NPM)" \
		"$(LAB_TMP)" \
		"$(LAB_TMUX_DIR)" \
		"$(LAB_HOST_DIR)/backups"
	@if [ ! -f "$(LAB_HOME)/zsh/.zshrc" ]; then \
		printf '%s\n' \
			'# Isolated Clico lab zsh config (.local-lab/home/zsh/.zshrc)' \
			'export PATH="$(LAB_NPM)/bin:$(PHP83_BIN):$$PATH"' \
			'export PS1="[clico-lab zsh] %~ %# "' \
			> "$(LAB_HOME)/zsh/.zshrc"; \
	fi
	@if [ ! -f "$(LAB_HOME)/bash/bashrc" ]; then \
		printf '%s\n' \
			'# Isolated Clico lab bash config (.local-lab/home/bash/bashrc)' \
			'export PATH="$(LAB_NPM)/bin:$(PHP83_BIN):$$PATH"' \
			'export PS1="[clico-lab bash] \\w \\$$ "' \
			> "$(LAB_HOME)/bash/bashrc"; \
	fi
	@if [ ! -f "$(LAB_HOME)/sh/shrc" ]; then \
		printf '%s\n' \
			'# Isolated Clico lab POSIX sh config (.local-lab/home/sh/shrc)' \
			'export PATH="$(LAB_NPM)/bin:$(PHP83_BIN):$$PATH"' \
			'PS1="[clico-lab sh] $$ "' \
			> "$(LAB_HOME)/sh/shrc"; \
	fi
	@if [ ! -f "$(LAB_CONFIG)/tmux/tmux.conf" ]; then \
		printf '%s\n' \
			'# Isolated Clico lab tmux config (.local-lab/home/.config/tmux/tmux.conf)' \
			'# Avoid macOS login-shell path_helper reordering PHP 8.3 behind default PHP' \
			'set -g default-command "$${SHELL}"' \
			> "$(LAB_CONFIG)/tmux/tmux.conf"; \
	fi

setup-brew: ## Install/update macOS toolchain from Brewfile
	@brew bundle --file="$(CURDIR)/Brewfile"

setup-pwsh: ## Download & install signed PowerShell 7 osx-arm64.pkg
	@URL="$$(curl -fsSL https://api.github.com/repos/PowerShell/PowerShell/releases/latest \
		| python3 -c 'import json,sys; d=json.load(sys.stdin); print(next(a["browser_download_url"] for a in d["assets"] if a["name"].endswith("-osx-arm64.pkg")))')"; \
	TMP="/tmp/$$(basename "$$URL")"; \
	echo "PowerShell 7 package: $$URL"; \
	read -rp "Download and install to / via sudo installer? [y/N] " ANS; \
	[[ "$$ANS" =~ ^[Yy]$$ ]] || { echo "Cancelled."; exit 0; }; \
	curl -fL -o "$$TMP" "$$URL" && sudo installer -pkg "$$TMP" -target / && rm -f "$$TMP"

setup-orb: ## Create clico-ubuntu & clico-fedora via cloud-init YAML
	@if orb list 2>/dev/null | awk '{print $$1}' | grep -Fxq "$(ORB_UBUNTU)"; then \
		echo "SKIPPED: $(ORB_UBUNTU) already exists"; \
	else \
		orb create ubuntu "$(ORB_UBUNTU)" -c "$(CURDIR)/lab/orbstack/ubuntu.yaml"; \
	fi
	@if orb list 2>/dev/null | awk '{print $$1}' | grep -Fxq "$(ORB_FEDORA)"; then \
		echo "SKIPPED: $(ORB_FEDORA) already exists"; \
	else \
		orb create fedora "$(ORB_FEDORA)" -c "$(CURDIR)/lab/orbstack/fedora.yaml"; \
	fi

lab-teardown: ## Dry-run cleanup plan (CONFIRM=1 / DELETE_HOST_LAB=1)
	@if [ "$(CONFIRM)" = "1" ]; then \
		echo "Removing Tier 1 isolated lab state: $(LAB_LOCAL)"; \
		rm -rf "$(LAB_LOCAL)"; \
		if [ "$(DELETE_HOST_LAB)" = "1" ]; then \
			echo "Removing Tier 2 host lab folder: $(LAB_HOST_DIR)"; \
			rm -rf "$(LAB_HOST_DIR)"; \
		else \
			echo "KEPT Tier 2 host lab folder: $(LAB_HOST_DIR) (pass DELETE_HOST_LAB=1 to remove)"; \
		fi; \
	else \
		echo "DRY RUN — nothing deleted. Run 'make lab-teardown CONFIRM=1' to remove $(LAB_LOCAL)."; \
	fi

##@ Manual Playground

list: ## List manual *.php scripts in playground/
	@files=("$(PLAYGROUND_DIR)"/*.php); \
	if [ -e "$${files[0]}" ]; then \
		for f in "$${files[@]}"; do basename "$$f"; done; \
	else \
		echo "(no .php scripts in $(PLAYGROUND_DIR))"; \
	fi

run: ## Run SCRIPT (default: _smoke.php) with PHP 8.3
	@cd "$(PLAYGROUND_DIR)" && "$(PHP_BIN)" "$(SCRIPT)"

##@ Isolated macOS Shells & Multiplexers (state in .local-lab/)

shell-zsh: setup-lab-dirs ## zsh (ZDOTDIR & HISTFILE in .local-lab/)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) ZDOTDIR="$(LAB_HOME)/zsh" HISTFILE="$(LAB_STATE)/zsh_history" zsh -i

shell-bash3: setup-lab-dirs ## Legacy macOS /bin/bash 3.2 (--rcfile & HISTFILE isolated)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) HISTFILE="$(LAB_STATE)/bash3_history" /bin/bash --rcfile "$(LAB_HOME)/bash/bashrc" -i

shell-bash5: setup-lab-dirs ## Homebrew Bash 5.x (--rcfile & HISTFILE isolated)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) HISTFILE="$(LAB_STATE)/bash5_history" /opt/homebrew/bin/bash --rcfile "$(LAB_HOME)/bash/bashrc" -i

shell-sh: setup-lab-dirs ## POSIX /bin/sh (ENV & HISTFILE isolated)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) ENV="$(LAB_HOME)/sh/shrc" HISTFILE="$(LAB_STATE)/sh_history" /bin/sh -i

shell-fish: setup-lab-dirs ## fish shell (uses XDG_* dirs in .local-lab/)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) fish

shell-nu: setup-lab-dirs ## Nushell (check ~/Library/Application Support/nushell too)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) nu

shell-pwsh: setup-lab-dirs ## PowerShell 7 (profile/history follow XDG_* into .local-lab/)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) pwsh

shell-tmux: setup-lab-dirs ## tmux session in playground/ (isolated socket & tmux.conf)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) TMUX_TMPDIR="$(LAB_TMUX_DIR)" tmux -f "$(LAB_CONFIG)/tmux/tmux.conf" new-session -c "$(PLAYGROUND_DIR)"

shell-zellij: setup-lab-dirs ## zellij session in playground/ (ZELLIJ_CONFIG_DIR isolated)
	@cd "$(PLAYGROUND_DIR)" && $(LAB_ENV) ZELLIJ_CONFIG_DIR="$(LAB_CONFIG)/zellij" zellij

##@ Native macOS Terminals (new window in playground/)

term-terminal: ## Built-in Terminal.app (no truecolor; keep plain system font)
	@open -a Terminal "$(PLAYGROUND_DIR)"

term-ghostty: ## Ghostty (new window in playground/)
	@open -na Ghostty.app --args --working-directory="$(PLAYGROUND_DIR)"

term-iterm: ## iTerm2 (opens playground/)
	@open -a iTerm "$(PLAYGROUND_DIR)"

term-kitty: ## Kitty (new window in playground/)
	@if command -v kitty >/dev/null 2>&1; then \
		kitty --directory "$(PLAYGROUND_DIR)" >/dev/null 2>&1 & \
	else \
		open -na kitty.app --args --directory "$(PLAYGROUND_DIR)"; \
	fi

term-wezterm: ## WezTerm nightly (new window in playground/)
	@if command -v wezterm >/dev/null 2>&1; then \
		wezterm start --cwd "$(PLAYGROUND_DIR)" >/dev/null 2>&1 & \
	else \
		open -na WezTerm.app --args start --cwd "$(PLAYGROUND_DIR)"; \
	fi

term-alacritty: ## Alacritty (new window in playground/; optional install)
	@open -na Alacritty.app --args --working-directory "$(PLAYGROUND_DIR)"

##@ OrbStack Linux Shells (current terminal)

orb-ubuntu: ## Login bash shell inside clico-ubuntu in playground/
	@orb -m "$(ORB_UBUNTU)" bash -c 'DIR="$(PLAYGROUND_DIR)"; [ -d "$$DIR" ] || DIR="/mnt/mac$$DIR"; cd "$$DIR" && exec bash -l'

orb-fedora: ## Login bash shell inside clico-fedora in playground/
	@orb -m "$(ORB_FEDORA)" bash -c 'DIR="$(PLAYGROUND_DIR)"; [ -d "$$DIR" ] || DIR="/mnt/mac$$DIR"; cd "$$DIR" && exec bash -l'

##@ OrbStack Linux GUI Terminals (OrbStack v2.3.x+)

ORB_GUI_LAUNCH = orb -m "$(1)" bash -lc 'DIR="$(PLAYGROUND_DIR)"; [ -d "$$DIR" ] || DIR="/mnt/mac$$DIR"; cd "$$DIR" && nohup $(2) >/dev/null 2>&1 &'

orb-gui-ptyxis: ## Ptyxis (default machine: clico-fedora; override ORB_MACHINE)
	@$(call ORB_GUI_LAUNCH,$(or $(ORB_MACHINE),$(ORB_FEDORA)),ptyxis --working-directory="$$DIR")

orb-gui-konsole: ## Konsole (default machine: clico-ubuntu)
	@$(call ORB_GUI_LAUNCH,$(or $(ORB_MACHINE),$(ORB_UBUNTU)),konsole --workdir "$$DIR")

orb-gui-foot: ## Foot, Wayland-only (default machine: clico-ubuntu)
	@$(call ORB_GUI_LAUNCH,$(or $(ORB_MACHINE),$(ORB_UBUNTU)),foot --working-directory="$$DIR")

orb-gui-gnome-terminal: ## GNOME Terminal (default machine: clico-ubuntu)
	@$(call ORB_GUI_LAUNCH,$(or $(ORB_MACHINE),$(ORB_UBUNTU)),gnome-terminal --working-directory="$$DIR")

orb-gui-xterm: ## Classic xterm (default machine: clico-ubuntu)
	@$(call ORB_GUI_LAUNCH,$(or $(ORB_MACHINE),$(ORB_UBUNTU)),xterm)

##@ Docker / Alpine Containers (no ext-mbstring)

docker-alpine: setup-lab-dirs ## Interactive php:8.3-cli-alpine shell in /app/playground
	@docker run -it --rm \
		-e TMPDIR=/app/.local-lab/tmp \
		-e HISTFILE=/app/.local-lab/home/.local/state/alpine_sh_history \
		-v "$(CURDIR):/app" -w /app/playground php:8.3-cli-alpine sh

docker-alpine-dumb: setup-lab-dirs ## Same Alpine shell with LANG=C TERM=dumb NO_COLOR=1
	@docker run -it --rm \
		-e LANG=C -e TERM=dumb -e NO_COLOR=1 \
		-e TMPDIR=/app/.local-lab/tmp \
		-e HISTFILE=/app/.local-lab/home/.local/state/alpine_sh_history \
		-v "$(CURDIR):/app" -w /app/playground php:8.3-cli-alpine sh
