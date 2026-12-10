#!/usr/bin/env bash
# Run once on a fresh Ubuntu 22.04 VM:  sudo bash deploy/setup-vm.sh   (it reboots at the end)
set -euo pipefail

# 1. Docker
curl -fsSL https://get.docker.com | sh
usermod -aG docker "${SUDO_USER:-ubuntu}"

# 2. Judge0's sandbox (isolate) needs cgroup v1
sed -i 's/^GRUB_CMDLINE_LINUX="\(.*\)"/GRUB_CMDLINE_LINUX="\1 systemd.unified_cgroup_hierarchy=0"/' /etc/default/grub
grep -q unified_cgroup_hierarchy /etc/default/grub && update-grub

# 3. Firewall: only SSH + web (Judge0 is never exposed)
ufw allow OpenSSH && ufw allow 80/tcp && ufw allow 443/tcp && ufw --force enable

# 4. A little swap so a burst of submissions can't OOM-kill MySQL
if ! swapon --show | grep -q swapfile; then
  fallocate -l 4G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

echo "Rebooting to apply cgroup v1..."; sleep 3; reboot
