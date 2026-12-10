# MyParcel for OpenCart 4

The official MyParcel extension for OpenCart 4. It connects an OpenCart store
to MyParcel: the customer chooses a delivery option in the checkout, and you
create the shipments, the labels and the track & trace links from the OpenCart
admin.

The [manual on the developer portal](https://developer.myparcel.com/platforms/opencart.html)
describes each setting.

> The extension is currently in pre-release. The latest version in the
> extension manifest is `1.0.0-beta.10`.

## Requirements

- OpenCart 4.1.0.3 or newer
- PHP 8.2 or newer
- A MyParcel account and API key

## Features

- MyParcel delivery options in the checkout, with pickup locations and optional delivery dates
- Capability-driven carriers, services and configured package types
- Manual shipment export from the order overview and order detail page
- Multiple shipments per order
- PDF labels and track & trace
- Product weight, package dimensions from the settings, and customs declarations for
  shipments outside the EU
- Clear API validation messages in the OpenCart admin
- English, Dutch and Italian translations

## Installation

Download the `.ocmod.zip` package from the
[Releases page](https://github.com/myparcelnl/opencart4/releases). Keep the file name
`myparcel.ocmod.zip`: OpenCart takes the code of the extension from it.

In OpenCart:

1. Go to **Extensions > Installer** and upload the package.
2. Go to **Extensions > Extensions**, select **Modules** and install MyParcel.
3. On the same page, select **Shipping** and install MyParcel, then configure
   the shipping method (rate, geo zone and status).
4. Go to **Extensions > Modifications** and click **Refresh**.
5. Open the MyParcel settings, set the status to enabled, enter the API key and save.
6. Click **Import carrier configuration** to load the carriers for your
   account.

## Contributing

Read [CONTRIBUTING.md](CONTRIBUTING.md) before you open an issue or a pull request.
Report a security issue in private, as [SECURITY.md](SECURITY.md) says.

## License

This project is licensed under the [MIT License](LICENSE.txt).
