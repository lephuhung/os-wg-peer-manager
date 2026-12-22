# WireGuard Peer Manager for OPNsense

Give a contractor temporary VPN access without replacing an existing WireGuard instance. Pick a deadline, download the client configuration once and check the peer's state in **VPN → WireGuard → Peer Manager**.

**Independent prerelease for OPNsense Community Edition 26.7 amd64.** This is a third-party package under evaluation. OPNsense has not accepted or endorsed it. Start on a disposable firewall with a separate management path.

[Tiếng Việt](README.vi.md) · [Releases](https://github.com/lephuhung/os-wg-peer-manager/releases) · [Issue tracker](https://github.com/lephuhung/os-wg-peer-manager/issues)

## Install or upgrade

1. Back up the firewall configuration. Review unapplied native changes and ensure you have console access independent of the tunnel.
2. Download the package and SHA256SUMS from the same release. The checksum checks integrity. The package is not signed by OPNsense.
3. On the target OPNsense console, compare the checksum before installing.

```sh
sha256 -q os-wg-peer-manager-0.2.0.pkg
cat SHA256SUMS
pkg add ./os-wg-peer-manager-0.2.0.pkg
pkg check -s os-wg-peer-manager
```

For an existing local 0.1.4 installation, use `pkg add -f ./os-wg-peer-manager-0.2.0.pkg` in place of the add command after verifying the file. The package origin changed. Installation refreshes configd, the menu and the scheduler. It does not enroll native peers automatically. Previously managed peers keep their metadata and existing deadlines can take effect immediately.

## Use

- Select an enabled instance. Enter the public endpoint, client routes and optional DNS. These settings are saved per instance. This plugin does not configure firewall rules, routing or NAT.
- Choose a peer name and a lifetime. Automatic address allocation uses IPv4 /16 through /30, reserving disabled peers and matching site-to-site prefixes. Scan the QR locally or download the file. Keep it confidential.
- To manage an existing peer, select **Adopt**. For batches, filter the list first, then check the count before confirming. The preview lists the first ten names. All eligible matches are included, up to 250 per operation. Changes to the reviewed entries invalidate the batch. Keys, addresses and enabled flags are preserved. Adoption sets no expiry.
- Each adopted peer must belong to exactly one instance with a verifiable state. Local interface keys, duplicate peer keys on the same instance and malformed addresses are excluded. Correct conflicts in the native editor.
- **Renew** extends from the later of now or the existing deadline. Dates use browser local time. Renewal leaves disabled peers off. To permanently delete, disable first and wait for verified removal from the running interface.
- To change language, use the button at the top of the form. It reloads the page. Save one-time exports first.

## Operational limits

- The scheduler runs once per minute. It relies on the firewall clock, cron, configd and a working interface. A saved change may still be pending. Check the live peer list after revocation. Never rely on the scheduler as the only control for time-critical access.
- Changes use the OPNsense WireGuard models and may regenerate the full instance template. Avoid concurrent edits and apply any pending native settings first. Unmanaged key differences block full sync. Disabling an owned peer can still remove its key during a conflict.
- Existing peer private keys cannot be recovered. Optional key retention for newly created peers puts secrets in the firewall configuration and backups. Use trusted administrators only. The peer privilege allows creation and export. Adoption, deletion and orphan cleanup require the additional admin privilege.
- For removal run `pkg delete os-wg-peer-manager`. Native peers and saved metadata remain. Expiry enforcement stops. Disable any temporary access before removing the plugin. Old backups may contain private keys.
- Tested on an isolated 26.7 amd64 live system. HA, multi-site deployments, WAN handshakes and other releases have not been validated for this prerelease.

## Build and test

The only subtree intended for a future plugin submission is [security/wg-peer-manager](security/wg-peer-manager). Use a clean checkout of [opnsense/plugins](https://github.com/opnsense/plugins) on an OPNsense development VM. The tested framework revision is `bf27bfa2cadf9f0ed08efd13008d7b1cb7ce0e44`.

```sh
php tests/policy.php
php tests/manager.php
node --check security/wg-peer-manager/src/opnsense/www/js/wgpeermanager.js
git clone https://github.com/opnsense/plugins.git /tmp/plugins
git -C /tmp/plugins checkout bf27bfa2cadf9f0ed08efd13008d7b1cb7ce0e44
cp -R security/wg-peer-manager /tmp/plugins/security/
make -C /tmp/plugins/security/wg-peer-manager PLUGIN_DEVEL= \
  PLUGIN_HASH="$(git rev-parse --short=9 HEAD)" PLUGIN_TREE="$(git rev-parse --short=9 'HEAD^{tree}')" package
```

Run the syntax and model tests on a development machine with PHP 8.2+ and Node.js. The build uses FreeBSD make and pkg. The package is under `work/pkg`. Omitting the PLUGIN_DEVEL override on the development branch adds a -devel suffix.

## Contributing

Use synthetic examples. Never attach client configurations, QR codes, private keys, real endpoint details or firewall backups to issues. Include the OPNsense and plugin versions, reproduction steps and expected behavior. This project was developed with assistance from OpenAI Codex (GPT-6). Distributed under the [BSD 2-Clause license](LICENSE).
