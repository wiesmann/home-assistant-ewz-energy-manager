# EWZ-Energy Manager access bridge for Home Assistant

This repository contains a very basic PHP script which allows to integrate the Energy Manager module with Home-Assistant.
This energy manager module is installed by the electrical company of Zürich (EWZ) but offers no integration.

## Installation

The script is intended to run on any web-server that runs in the same LAN as the both the energy-manager and  home assistant.
Just replace the value of `EM_PASSWORD` with the password of the energy manager. 
The script assumes that the energy lives at the address `energiemanager.home`, 
if this is not the case, you also will need to update that as well. 

On the home assistant side, add the content of `config.yaml` to your `config.yaml`. 
This configuration assumes that the PHP script mentioned above is served at address
`http://192.168.1.4/energy.php`, update as needed.