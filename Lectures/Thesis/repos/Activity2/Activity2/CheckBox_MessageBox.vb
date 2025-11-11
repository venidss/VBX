Public Class CheckBox_MessageBox
    Inherits System.Windows.Forms.Form

    Private Sub CheckBoxMessageBox_Load(sender As Object, e As EventArgs) Handles MyBase.Load
        Me.Text = "WELCOME TO THE WORLD OF OPTIONS!!!"
        Me.BackColor = Color.LightPink
    End Sub

    Private Sub CheckBox1_CheckedChanged(sender As Object, e As EventArgs) Handles CheckBox1.CheckedChanged
        TextDisplay.Text = "You choose Metrobank"
        TextDisplay.TextAlign = HorizontalAlignment.Center
        MessageBox.Show("Thank you for choosing Metrobank. You're in goodhands with us!")
    End Sub

    Private Sub CheckBox2_CheckedChanged(sender As Object, e As EventArgs) Handles CheckBox2.CheckedChanged
        TextDisplay.Text = "Your next choice is Landbank of the Philippines"
        TextDisplay.TextAlign = HorizontalAlignment.Center
        MessageBox.Show("Thank you for choosing Landbank, the number one trusted bank in the Philippines")
    End Sub

    Private Sub CheckBox3_CheckedChanged(sender As Object, e As EventArgs) Handles CheckBox3.CheckedChanged
        TextDisplay.Text = "Your next choice is Bank of the Philippines Island"
        TextDisplay.TextAlign = HorizontalAlignment.Center
        MessageBox.Show("Thank you for choosing BPI, the number one bank of the country")
    End Sub

    Private Sub CheckBox4_CheckedChanged(sender As Object, e As EventArgs) Handles CheckBox4.CheckedChanged
        TextDisplay.Text = "Your next choice is Philippine Natonal Bank"
        TextDisplay.TextAlign = HorizontalAlignment.Center
        MessageBox.Show("Thank you for choosing PNB, the safest bank of the country")
    End Sub

    Private Sub CheckBox5_CheckedChanged(sender As Object, e As EventArgs) Handles CheckBox5.CheckedChanged
        TextDisplay.Text = "Your next choice is Banco De Oro"
        TextDisplay.TextAlign = HorizontalAlignment.Center
        MessageBox.Show("Thank you for choosing BDO, We find ways")
    End Sub

    Private Sub CheckBox6_CheckedChanged(sender As Object, e As EventArgs) Handles CheckBox6.CheckedChanged
        TextDisplay.Text = "Your next choice is Streling Bank"
        TextDisplay.TextAlign = HorizontalAlignment.Center
        MessageBox.Show("Thank you for choosing Sterling Bank, the bank endorse by Cris Tiu")
    End Sub

    Private Sub CheckBox7_CheckedChanged(sender As Object, e As EventArgs) Handles CheckBox7.CheckedChanged
        TextDisplay.Text = "Your next choice is Gcash"
        TextDisplay.TextAlign = HorizontalAlignment.Center
        MessageBox.Show("Thank you for choosing Gcash, the number finance super app")
    End Sub

    Private Sub CheckBox8_CheckedChanged(sender As Object, e As EventArgs) Handles CheckBox8.CheckedChanged
        TextDisplay.Text = "Your next choice is Maribank"
        TextDisplay.TextAlign = HorizontalAlignment.Center
        MessageBox.Show("Thank you for choosing Maribank, Simple, Reliable and Rewarding")
    End Sub
End Class
