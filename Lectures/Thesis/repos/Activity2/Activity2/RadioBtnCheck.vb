Public Class RadioBtnCheck
    Private Sub foodA_CheckedChanged(sender As Object, e As EventArgs) Handles foodA.CheckedChanged
        Me.BackColor = Color.LightCyan
        foodB.Checked = False
        DisplayPictureBox.Image = Image.FromFile("C:\Users\PC\Desktop\RadioBtnCheck\BundleA.png")
        A_Chicken.Checked = True
        A_Fries.Checked = True
        A_Coke.Checked = True
        A_Side.Checked = True
        A_Pizza.Checked = True
        B_HaloHalo.Checked = False
        B_Chicken.Checked = False
        B_Carbonara.Checked = False
        B_Fries.Checked = False
        B_Pizza.Checked = False
        PriceTextBox.Text = "999.00"
        DiscountTextBox.Text = "(20% of the price) 199.80"
    End Sub
    Private Sub foodB_CheckedChangednd(sender As Object, e As EventArgs) Handles foodB.CheckedChanged
        Me.BackColor = Color.LightBlue
        foodA.Checked = False
        DisplayPictureBox.Image = Image.FromFile("C:\Users\PC\Desktop\RadioBtnCheck\BundleB.png")
        A_Chicken.Checked = False
        A_Fries.Checked = False
        A_Coke.Checked = False
        A_Side.Checked = False
        A_Pizza.Checked = False
        B_HaloHalo.Checked = True
        B_Chicken.Checked = True
        B_Carbonara.Checked = True
        B_Fries.Checked = True
        B_Pizza.Checked = True
        PriceTextBox.Text = "1299.00"
        DiscountTextBox.Text = "(15% of the price) 194.85"
    End Sub

    Private Sub ClearBtn_Click(sender As Object, e As EventArgs) Handles ClearBtn.Click
        foodA.Checked = False
        foodB.Checked = False
        DisplayPictureBox.Image = Image.FromFile("C:\Users\PC\Desktop\RadioBtnCheck\White.png")
        A_Chicken.Checked = False
        A_Fries.Checked = False
        A_Coke.Checked = False
        A_Side.Checked = False
        A_Pizza.Checked = False
        B_HaloHalo.Checked = False
        B_Chicken.Checked = False
        B_Carbonara.Checked = False
        B_Fries.Checked = False
        B_Pizza.Checked = False
        PriceTextBox.Clear()
        DiscountTextBox.Clear()
    End Sub
    Private Sub ExitBtn_Click(sender As Object, e As EventArgs) Handles ExitBtn.Click
        Me.Close()
    End Sub
End Class